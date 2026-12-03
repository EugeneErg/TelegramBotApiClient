<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Result\Article;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Update\GuestMessageReceived;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageEvent;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class GuestQueriesTest extends TestCase
{
    public function testGuestMessageIsAnsweredWithAnInlineResult(): void
    {
        $event = Mappers::updates()->update(Wire::hydrate(Fixtures::update(1, ['guest_message' => Fixtures::message(5, [
            'text' => '@bot погода',
            'guest_query_id' => 'gq1',
            'guest_bot_caller_user' => Fixtures::user(7),
        ])]), W\Update::class))->event;

        self::assertInstanceOf(GuestMessageReceived::class, $event);
        self::assertNotContains(MessageEvent::class, class_implements($event));
        self::assertSame('gq1', $event->message->guestQuery?->value);
        self::assertInstanceOf(User::class, $event->message->guestCaller);

        $client = new FakeRawClient(static fn(): W\SentGuestMessage => new W\SentGuestMessage('im1'));
        $bot = Gateways::bot($client);
        $sent = $bot->answerGuestQuery($event->message, new Article('a', 'Погода', new TextMessage('+5')));

        self::assertSame('im1', $sent->value);
        $call = $client->lastCall();
        self::assertInstanceOf(M\AnswerGuestQuery::class, $call);
        self::assertSame('gq1', $call->guestQueryId);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('answerGuestQuery');
        $bot->reply($event->message, TextMessage::plain('так не дойдёт'));
    }

    public function testOrdinaryMessageFields(): void
    {
        $message = Mappers::messages()->message(Wire::hydrate(Fixtures::message(6, [
            'text' => 'x',
            'sender_tag' => 'модератор',
            'receiver_user' => Fixtures::user(8),
            'guest_bot_caller_chat' => Fixtures::supergroup(),
        ]), W\Message::class));

        self::assertSame('модератор', $message->senderTag);
        self::assertSame(8, $message->receiver?->id->value);
        self::assertInstanceOf(Chat::class, $message->guestCaller);
        self::assertNull($message->guestQuery);

        $this->expectException(InvalidArgumentException::class);
        Gateways::bot(new FakeRawClient(static fn(): bool => true))->answerGuestQuery($message, new Article('a', 'x', new TextMessage('x')));
    }
}
