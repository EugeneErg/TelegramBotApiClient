<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use Closure;
use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ChecklistItem;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ChecklistMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use EugeneErg\TelegramBotApiClient\Domain\Update\BusinessMessageReceived;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A message received through a business connection is edited through the same connection.
 */
final class BusinessEditsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(Bot, Message): mixed, string}>
     */
    public static function edits(): iterable
    {
        yield 'text' => [static fn(Bot $bot, Message $m) => $bot->editText($m, 'new'), 'editMessageText'];
        yield 'caption' => [static fn(Bot $bot, Message $m) => $bot->editCaption($m, 'new'), 'editMessageCaption'];
        yield 'keyboard' => [static fn(Bot $bot, Message $m) => $bot->editKeyboard($m, null), 'editMessageReplyMarkup'];
        yield 'media' => [static fn(Bot $bot, Message $m) => $bot->editMedia($m, new PhotoMessage(new FileId('p'))), 'editMessageMedia'];
        yield 'live location' => [static fn(Bot $bot, Message $m) => $bot->updateLiveLocation($m, new GeoPoint(1, 2)), 'editMessageLiveLocation'];
        yield 'stop live location' => [static fn(Bot $bot, Message $m) => $bot->stopLiveLocation($m), 'stopMessageLiveLocation'];
        yield 'checklist' => [static fn(Bot $bot, Message $m) => $bot->editChecklist($m, new ChecklistMessage('T', [new ChecklistItem(1, 'a')])), 'editMessageChecklist'];
    }

    /**
     * @param Closure(Bot, Message): mixed $edit
     */
    #[DataProvider('edits')]
    public function testEditGoesThroughTheConnection(Closure $edit, string $method): void
    {
        $fake = new FakeTelegram();
        $event = $fake->update(['business_message' => [
            'text' => 'hi', 'date' => 1, 'business_connection_id' => 'bc',
            'chat' => ['id' => 5, 'type' => 'private', 'first_name' => 'Ann'],
        ]])->event;
        self::assertInstanceOf(BusinessMessageReceived::class, $event);

        $edit($fake->telegram()->bot(), $event->message);

        self::assertSame('bc', $fake->lastCall($method)->parameter('business_connection_id'));
    }
}
