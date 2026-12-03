<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\ChecklistTaskId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Photo;
use EugeneErg\TelegramBotApiClient\Domain\Message\Forward\HiddenUserOrigin;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\Fragments;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\PlainText;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\Styled;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\TextStyle;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollOptionId;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\AttachmentCollector;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class RepliesTest extends TestCase
{
    public function testExternalReplyWithContent(): void
    {
        $reply = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, [
            'text' => 'Nice',
            'external_reply' => [
                'origin' => ['type' => 'hidden_user', 'date' => 1_700_000_000, 'sender_user_name' => 'Ghost'],
                'chat' => ['id' => -100, 'type' => 'channel', 'title' => 'News'],
                'message_id' => 77,
                'photo' => [['file_id' => 'p', 'file_unique_id' => 'up', 'width' => 10, 'height' => 10]],
                'has_media_spoiler' => true,
            ],
            'quote' => ['text' => 'Hi', 'position' => 3, 'rich_texts' => [['type' => 'bold', 'text' => 'Hi']]],
            'reply_to_poll_option_id' => 'opt1',
        ]), W\Message::class))->reply;

        self::assertNotNull($reply?->external);
        self::assertInstanceOf(HiddenUserOrigin::class, $reply->external->origin);
        self::assertSame(-100, $reply->external->chat?->id->value);
        self::assertSame(77, $reply->external->messageId?->value);
        self::assertInstanceOf(Photo::class, $reply->external->content);
        self::assertTrue($reply->external->content->hasSpoiler);
        self::assertSame('Hi', $reply->quote?->rich?->plainText());
        self::assertSame('opt1', $reply->pollOption?->value);
        self::assertNull($reply->message);
    }

    public function testStoryAndChecklistTaskReplies(): void
    {
        $reply = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, [
            'text' => 'Wow',
            'reply_to_story' => ['chat' => ['id' => -5, 'type' => 'channel', 'title' => 'C'], 'id' => 9],
        ]), W\Message::class))->reply;
        self::assertSame(9, $reply?->story?->id->value);

        $task = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, [
            'text' => 'Done?',
            'reply_to_message' => Fixtures::message(2, ['text' => 'list']),
            'reply_to_checklist_task_id' => 4,
        ]), W\Message::class))->reply;
        self::assertSame(4, $task?->checklistTask?->value);
    }

    public function testOutgoingRichQuoteAndPollOption(): void
    {
        $method = Mappers::sendMethods()->send(
            new Outgoing\TextMessage(MessageText::plain('Agree')),
            new ChatId(1),
            null,
            new Outgoing\SendOptions(new Outgoing\ReplyTo(
                new MessageId(5),
                quote: new Fragments(new Styled(TextStyle::Bold, new PlainText('Hi')), new PlainText(' all')),
                quotePosition: 0,
                pollOption: new PollOptionId('opt1'),
            )),
        );

        $payload = (new Normalizer(Wire::schema()))->normalizeMethod($method, new AttachmentCollector());
        self::assertSame([
            'message_id' => 5,
            'quote_rich_texts' => [['type' => 'bold', 'text' => 'Hi'], ' all'],
            'quote_position' => 0,
            'poll_option_id' => 'opt1',
        ], $payload['reply_parameters'] ?? null);
    }

    public function testChecklistTaskAndPollOptionAreExclusive(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Outgoing\ReplyTo(new MessageId(5), checklistTask: new ChecklistTaskId(1), pollOption: new PollOptionId('a'));
    }
}
