<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\Inline\Result\Article;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ReplyTo;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageReceived;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use EugeneErg\TelegramBotApiClient\Tests\Double\DomainBuilder;
use PHPUnit\Framework\TestCase;

/**
 * A reply goes where the message it answers is, unless told otherwise.
 */
final class ReplyOptionsTest extends TestCase
{
    public function testReplyInATopicStaysInTheTopic(): void
    {
        $fake = new FakeTelegram();
        $fake->telegram()->bot()->reply(self::message($fake, ['is_topic_message' => true, 'message_thread_id' => 5]), new TextMessage('hi'));

        self::assertSame(5, $fake->lastCall('sendMessage')->parameter('message_thread_id'));
    }

    public function testThreadOfANonTopicMessageIsNotFollowed(): void
    {
        $fake = new FakeTelegram();
        $fake->telegram()->bot()->reply(self::message($fake, ['message_thread_id' => 5]), new TextMessage('hi'));

        self::assertFalse($fake->lastCall('sendMessage')->has('message_thread_id'));
    }

    public function testGivenThreadAndReplyTargetWin(): void
    {
        $fake = new FakeTelegram();
        $options = (new SendOptions())->inThread(new MessageThreadId(9))->withReplyTo(new ReplyTo(new MessageId(3)));
        $fake->telegram()->bot()->reply(self::message($fake, ['is_topic_message' => true, 'message_thread_id' => 5]), new TextMessage('hi'), options: $options);
        $call = $fake->lastCall('sendMessage');

        self::assertSame(9, $call->parameter('message_thread_id'));
        self::assertSame(['message_id' => 3], $call->parameter('reply_parameters'));
    }

    public function testRepliesQuoteTheMessageByDefault(): void
    {
        $fake = new FakeTelegram();
        $message = self::message($fake, []);
        $fake->telegram()->bot()->reply($message, new TextMessage('hi'));

        self::assertSame(['message_id' => $message->id->value], $fake->lastCall('sendMessage')->parameter('reply_parameters'));
    }

    public function testPreparedMessagesMayBeSharedToAnyOneKindOfChat(): void
    {
        $fake = new FakeTelegram();
        $bot = $fake->telegram()->bot();
        $article = (new DomainBuilder())->build(Article::class);

        foreach (['allowUsers', 'allowBots', 'allowGroups', 'allowChannels'] as $flag) {
            $bot->savePreparedInlineMessage(7, $article, ...[$flag => true]);
        }

        self::assertCount(4, $fake->calls('savePreparedInlineMessage'));
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function message(FakeTelegram $fake, array $fields): Message
    {
        $event = $fake->update(['message' => $fields + ['text' => 'hi', 'date' => 1, 'chat' => ['id' => -100, 'type' => 'supergroup', 'title' => 'G']]])->event;
        self::assertInstanceOf(MessageReceived::class, $event);

        return $event->message;
    }
}
