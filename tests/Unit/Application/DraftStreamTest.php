<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Draft\DraftId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMessage;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageGenerationStopped;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;

final class DraftStreamTest extends TestCase
{
    public function testStreamsThenSendsTheFinalMessage(): void
    {
        $client = $this->client();
        $stream = Gateways::bot($client)->draft(42, new MessageThreadId(5), canStop: true, keepOnStop: true, id: 9);

        $stream->thinking();
        $stream->show('Привет');
        $stream->show(MessageText::html('Привет, <b>мир</b>'));
        $message = $stream->finish('Привет, мир');

        self::assertSame('Привет, мир', (string) $message->text());
        self::assertEquals([
            new M\SendMessageDraft(42, 9, 5, '', canStop: true, keepOnStop: true),
            new M\SendMessageDraft(42, 9, 5, 'Привет', canStop: true, keepOnStop: true),
            new M\SendMessageDraft(42, 9, 5, 'Привет, <b>мир</b>', 'HTML', canStop: true, keepOnStop: true),
            new M\SendMessage('Привет, мир', chatId: 42, messageThreadId: 5),
        ], $client->calls);
    }

    public function testDefaultsAreMinimalAndIdentifierIsRandom(): void
    {
        $client = $this->client();
        $bot = Gateways::bot($client);

        $first = $bot->draft(42);
        $first->show('a');

        self::assertEquals(new M\SendMessageDraft(42, $first->id()->value, text: 'a'), $client->lastCall());
        self::assertFalse($first->id()->equals($bot->draft(42)->id()));
    }

    public function testFinishedStreamCannotBeReused(): void
    {
        $stream = Gateways::bot($this->client())->draft(42);
        $stream->finish('done');

        $this->expectException(LogicException::class);
        $stream->show('late');
    }

    public function testFinishedStreamCannotBeFinishedAgain(): void
    {
        $stream = Gateways::bot($this->client())->draft(42);
        $stream->finish('done');

        $this->expectException(LogicException::class);
        $stream->finish('again');
    }

    public function testFinishedStreamShowsNoRichDraft(): void
    {
        $stream = Gateways::bot($this->client())->draft(42);
        $stream->finish('done');

        $this->expectException(LogicException::class);
        $stream->show(RichMessage::html('<p>late</p>'));
    }

    public function testFinalMessageStaysInTheDraftThread(): void
    {
        $stream = Gateways::bot($this->client())->draft(42, new MessageThreadId(5));

        $this->expectException(InvalidArgumentException::class);
        $stream->finish('done', options: new SendOptions(threadId: new MessageThreadId(6)));
    }

    public function testKeepOnStopNeedsTheStopButton(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Gateways::bot($this->client())->draft(42, keepOnStop: true);
    }

    public function testDraftIdentifierMustBeNonZero(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new DraftId(0);
    }

    public function testStopUpdateIsMatchedToItsStream(): void
    {
        $bot = Gateways::bot($this->client());
        $stream = $bot->draft(42, id: 9);

        $update = Mappers::updates()->update(Wire::hydrate(Fixtures::update(1, ['stopped_message_generation' => [
            'chat' => Fixtures::chat(),
            'message_thread_id' => 5,
            'draft_id' => 9,
        ]]), W\Update::class));

        self::assertInstanceOf(MessageGenerationStopped::class, $update->event);
        self::assertSame(5, $update->event->stop->threadId?->value);
        self::assertTrue($stream->isStoppedBy($update->event->stop));
        self::assertFalse($bot->draft(42, id: 10)->isStoppedBy($update->event->stop));
        self::assertFalse($bot->draft(new ChatId(43), id: 9)->isStoppedBy($update->event->stop));
    }

    private function client(): FakeRawClient
    {
        return new FakeRawClient(static fn(MethodInterface $method): mixed => $method instanceof M\SendMessage
            ? Wire::hydrate(Fixtures::message(1, ['text' => $method->text]), W\Message::class)
            : true);
    }
}
