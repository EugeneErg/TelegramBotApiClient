<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerFormat;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\CallbackButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\ReplyKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\TextButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageEffectId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ChecklistItem;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ChecklistMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\InvoiceMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PaidMediaMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PaidPhoto;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PollMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ReplyTo;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarsInvoice;
use EugeneErg\TelegramBotApiClient\Domain\Sticker\NewSticker;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSettings;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

/**
 * Wrong elements of arrays and options a method does not support fail at once, with a clear message.
 * Wrong arrays are passed through reflection: that is how code without static analysis reaches the library.
 */
final class StrictInputsTest extends TestCase
{
    /**
     * @return iterable<string, array{callable(): mixed, string}>
     */
    public static function wrongElements(): iterable
    {
        yield 'inline keyboard' => [static fn() => self::construct(InlineKeyboard::class, [[new CallbackButton('A', 'a'), 'B']]), 'Keyboard row 0: element [1] must be InlineButton, string given.'];
        yield 'reply keyboard row' => [static fn() => self::construct(ReplyKeyboard::class, [[new TextButton('A')]]), 'Keyboard rows: element [0] must be array, EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\TextButton given.'];
        yield 'reply keyboard button' => [static fn() => self::construct(ReplyKeyboard::class, [[['A']]]), 'Keyboard row 0: element [0] must be KeyboardButton, string given.'];
        yield 'checklist' => [static fn() => self::construct(ChecklistMessage::class, ['T', ['A']]), 'Checklist tasks: element [0] must be ChecklistItem, string given.'];
        yield 'paid media' => [static fn() => self::construct(PaidMediaMessage::class, [1, [new FileId('p')]]), 'Paid media: element [0] must be PaidMediaFile, EugeneErg\TelegramBotApiClient\Domain\File\FileId given.'];
        yield 'sticker emoji' => [static fn() => self::construct(NewSticker::class, [new FileId('f'), StickerFormat::Static, [1]]), 'Sticker emoji: element [0] must be string, int given.'];
        yield 'poll options' => [static fn() => self::invoke(null, PollMessage::class, 'quiz', ['Q', ['A', 2], 0]), 'Poll options: element [1] must be PollChoice or string, int given.'];
        yield 'allowed updates' => [static fn() => self::construct(WebhookSettings::class, ['https://example.com', null, null, null, null, ['message']]), 'Allowed updates: element [0] must be UpdateType, string given.'];
        yield 'message ids' => [static fn() => self::invoke(Gateways::bot(new FakeRawClient()), Bot::class, 'forwardMany', [-1, ['5'], 42]), 'Messages: element [0] must be MessageId or int, string given.'];
    }

    /**
     * @param callable(): mixed $create
     */
    #[DataProvider('wrongElements')]
    public function testWrongElementIsNamed(callable $create, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $create();
    }

    /**
     * @return iterable<string, array{callable(): mixed, string}>
     */
    public static function unsupportedOptions(): iterable
    {
        $bot = static fn() => Gateways::bot(new FakeRawClient());
        $message = new ChatMessage(new ChatId(-1), new MessageId(5));
        $business = (new SendOptions())->forBusinessConnection(new BusinessConnectionId('bc'));

        yield 'forward with reply' => [static fn() => $bot()->forward($message, 42, new SendOptions(new ReplyTo(new MessageId(1)))), 'A forwarded message cannot have the "reply to" option'];
        yield 'forward with paid broadcast' => [static fn() => $bot()->forward($message, 42, new SendOptions(allowPaidBroadcast: true)), '"paid broadcast"'];
        yield 'copy for business' => [static fn() => $bot()->copy($message, 42, options: $business), 'A copied message cannot have the "business connection" option'];
        yield 'batch with effect' => [static fn() => $bot()->copyMany(-1, [5], 42, options: new SendOptions(effect: new MessageEffectId('e'))), 'Copied messages cannot have the "message effect" option'];
        yield 'paid media with effect' => [static fn() => $bot()->send(new PaidMediaMessage(1, [new PaidPhoto(new FileId('p'))]), 42, options: new SendOptions(effect: new MessageEffectId('e'))), 'Paid media cannot have the "message effect" option'];
        yield 'checklist in topic' => [static fn() => $bot()->send(new ChecklistMessage('T', [new ChecklistItem(1, 'A')]), 42, options: $business->inThread(new MessageThreadId(3))), 'A checklist cannot have the "forum topic" option'];
        yield 'invoice for business' => [static fn() => $bot()->send(new InvoiceMessage(StarsInvoice::create('T', 'D', 'p', 1)), 42, options: $business), 'An invoice cannot have the "business connection" option'];
    }

    /**
     * @param callable(): mixed $send
     */
    #[DataProvider('unsupportedOptions')]
    public function testUnsupportedOptionIsRejected(callable $send, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $send();
    }

    /**
     * @param class-string $class
     * @param list<mixed> $arguments
     */
    private static function construct(string $class, array $arguments): object
    {
        return (new ReflectionClass($class))->newInstanceArgs($arguments);
    }

    /**
     * @param class-string $class
     * @param list<mixed> $arguments
     */
    private static function invoke(?object $object, string $class, string $method, array $arguments): mixed
    {
        return (new ReflectionMethod($class, $method))->invokeArgs($object, $arguments);
    }
}
