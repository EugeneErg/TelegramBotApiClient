<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use Closure;
use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\CallbackButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral\Ephemeral;
use EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral\EphemeralMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral\EphemeralMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\Album;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\AnimationMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\AudioMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ContactMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\DiceMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\DocumentMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\LivePhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\LocationMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\OutgoingContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PollMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ReplyTo;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\StickerMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VenueMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VideoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VideoNoteMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VoiceMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMessage;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EphemeralMessagesTest extends TestCase
{
    public function testSendingToOneUserAndAnsweringAButton(): void
    {
        $client = $this->client();
        $bot = Gateways::bot($client);

        $sent = $bot->send(TextMessage::plain('только тебе'), new ChatId(-100), options: (new SendOptions())->ephemeral(Ephemeral::for(7)));
        self::assertTrue($sent->isEphemeral());
        self::assertSame(5, $sent->ephemeralId?->value);
        self::assertEquals(new W\EphemeralMessageParameters(7), $this->lastSend($client)->ephemeralMessageParameters);

        $bot->send(new PhotoMessage(new FileId('p')), new ChatId(-100), options: (new SendOptions())->ephemeral(Ephemeral::answering(new CallbackQueryId('cb'), replaceMessage: true)));
        $photo = $client->lastCall();
        self::assertInstanceOf(M\SendPhoto::class, $photo);
        self::assertEquals(new W\EphemeralMessageParameters(callbackQueryId: 'cb', replaceCallbackQueryMessage: true), $photo->ephemeralMessageParameters);

        $bot->send(TextMessage::plain('всем'), new ChatId(-100));
        self::assertNull($this->lastSend($client)->ephemeralMessageParameters);
    }

    /**
     * @return iterable<string, array{OutgoingContent}>
     */
    public static function ephemeral(): iterable
    {
        $file = new FileId('f');

        yield 'text' => [TextMessage::plain('x')];
        yield 'photo' => [new PhotoMessage($file)];
        yield 'video' => [new VideoMessage($file)];
        yield 'live photo' => [new LivePhotoMessage($file, $file)];
        yield 'animation' => [new AnimationMessage($file)];
        yield 'audio' => [new AudioMessage($file)];
        yield 'document' => [new DocumentMessage($file)];
        yield 'voice' => [new VoiceMessage($file)];
        yield 'video note' => [new VideoNoteMessage($file)];
        yield 'sticker' => [new StickerMessage($file)];
        yield 'location' => [new LocationMessage(new GeoPoint(1, 2))];
        yield 'venue' => [new VenueMessage(new GeoPoint(1, 2), 'Cafe', 'Street')];
        yield 'contact' => [new ContactMessage('+100', 'Ann')];
        yield 'rich' => [RichMessage::html('<p>x</p>')];
    }

    #[DataProvider('ephemeral')]
    public function testKindsWithEphemeralSupportCarryTheParameters(OutgoingContent $content): void
    {
        $method = Mappers::sendMethods()->send($content, new ChatId(-100), null, (new SendOptions())->ephemeral(Ephemeral::for(7)));

        self::assertTrue(property_exists($method, 'ephemeralMessageParameters'));
        self::assertEquals(new W\EphemeralMessageParameters(7), $method->ephemeralMessageParameters);
    }

    /**
     * @return iterable<string, array{Closure(Bot, SendOptions): mixed}>
     */
    public static function notEphemeral(): iterable
    {
        yield 'poll' => [static fn(Bot $bot, SendOptions $options): mixed => $bot->send(PollMessage::regular('?', 'a', 'b'), -1, options: $options)];
        yield 'dice' => [static fn(Bot $bot, SendOptions $options): mixed => $bot->send(new DiceMessage(), -1, options: $options)];
        yield 'album' => [static fn(Bot $bot, SendOptions $options): mixed => $bot->sendAlbum(new Album(new PhotoMessage(new FileId('a')), new PhotoMessage(new FileId('b'))), -1, $options)];
        yield 'forward' => [static fn(Bot $bot, SendOptions $options): mixed => $bot->forward(new ChatMessage(new ChatId(1), new MessageId(2)), -1, $options)];
        yield 'copy' => [static fn(Bot $bot, SendOptions $options): mixed => $bot->copy(new ChatMessage(new ChatId(1), new MessageId(2)), -1, options: $options)];
        yield 'forward many' => [static fn(Bot $bot, SendOptions $options): mixed => $bot->forwardMany(1, [new MessageId(2)], -1, $options)];
    }

    /**
     * @param Closure(Bot, SendOptions): mixed $send
     */
    #[DataProvider('notEphemeral')]
    public function testKindsWithoutEphemeralSupportAreRejected(Closure $send): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('ephemeral');
        $send(Gateways::bot($this->client()), (new SendOptions())->ephemeral(Ephemeral::for(7)));
    }

    public function testReplyToEphemeralMessage(): void
    {
        try {
            new SendOptions(new ReplyTo(new EphemeralMessageId(3)));
            self::fail('A non-ephemeral reply to an ephemeral message was accepted.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('must itself be ephemeral', $exception->getMessage());
        }

        $incoming = Mappers::messages()->message(Wire::hydrate(Fixtures::message(0, ['text' => '/secret', 'ephemeral_message_id' => 3, 'from' => Fixtures::user(7)]), W\Message::class));
        self::assertTrue($incoming->isEphemeral());

        $client = $this->client();
        Gateways::bot($client)->reply($incoming, TextMessage::plain('ответ'));

        $call = $this->lastSend($client);
        self::assertEquals(new W\EphemeralMessageParameters(7), $call->ephemeralMessageParameters);
        self::assertSame(3, $call->replyParameters?->ephemeralMessageId);
        self::assertNull($call->replyParameters->messageId);

        Gateways::bot($client)->reply($incoming, TextMessage::plain('всем'), options: (new SendOptions())->ephemeral(Ephemeral::for(9)));

        self::assertEquals(new W\EphemeralMessageParameters(9), $this->lastSend($client)->ephemeralMessageParameters);
    }

    public function testEditingAndDeleting(): void
    {
        $client = $this->client();
        $bot = Gateways::bot($client);
        $sent = $bot->send(TextMessage::plain('x'), new ChatId(-100), options: (new SendOptions())->ephemeral(Ephemeral::for(7)));
        $target = EphemeralMessage::of($sent, 7);
        $keyboard = InlineKeyboard::singleButton(new CallbackButton('Ок', 'ok'));
        $client->calls = [];

        self::assertNull($bot->editText($target, MessageText::html('<b>новый</b>'), $keyboard));
        self::assertNull($bot->editText($target, RichMessage::html('<p>rich</p>')));
        self::assertNull($bot->editCaption($target, 'подпись', captionAboveMedia: true));
        self::assertNull($bot->editMedia($target, new PhotoMessage(new FileId('p'))));
        self::assertNull($bot->editKeyboard($target, null));
        $bot->delete($target);

        $address = ['chatId' => 42, 'receiverUserId' => 7, 'ephemeralMessageId' => 5];
        self::assertEquals([
            new M\EditEphemeralMessageText(...[...$address, 'text' => '<b>новый</b>', 'parseMode' => 'HTML', 'replyMarkup' => new W\InlineKeyboardMarkup([[new W\InlineKeyboardButton('Ок', callbackData: 'ok')]])]),
            new M\EditEphemeralMessageText(...[...$address, 'richMessage' => new W\InputRichMessage(html: '<p>rich</p>')]),
            new M\EditEphemeralMessageCaption(...[...$address, 'caption' => 'подпись', 'showCaptionAboveMedia' => true]),
            new M\EditEphemeralMessageMedia(...[...$address, 'media' => new W\InputMediaPhoto('p')]),
            new M\EditEphemeralMessageReplyMarkup(...$address),
            new M\DeleteEphemeralMessage(...$address),
        ], $client->calls);
    }

    public function testRegularMessageCanBeEditedToRichContent(): void
    {
        $client = $this->client();
        Gateways::bot($client)->editText(new ChatMessage(new ChatId(1), new MessageId(2)), RichMessage::markdown('# Итог'));

        self::assertEquals(new M\EditMessageText(chatId: 1, messageId: 2, richMessage: new W\InputRichMessage(markdown: '# Итог')), $client->lastCall());
    }

    public function testOnlyEphemeralMessagesHaveAnEphemeralAddress(): void
    {
        $plain = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['text' => 'x']), W\Message::class));

        $this->expectException(InvalidArgumentException::class);
        EphemeralMessage::of($plain, 7);
    }

    private function lastSend(FakeRawClient $client): M\SendMessage
    {
        $call = $client->lastCall();
        self::assertInstanceOf(M\SendMessage::class, $call);

        return $call;
    }

    private function client(): FakeRawClient
    {
        return new FakeRawClient(static fn(MethodInterface $method): mixed => match (true) {
            $method instanceof M\SendMessage => Wire::hydrate(Fixtures::message(1, ['text' => $method->text] + ($method->ephemeralMessageParameters === null ? [] : ['ephemeral_message_id' => 5])), W\Message::class),
            $method instanceof M\SendPhoto => Wire::hydrate(Fixtures::message(1, ['photo' => [Fixtures::photoSize('p', 90)]]), W\Message::class),
            $method instanceof M\EditMessageText => Wire::hydrate(Fixtures::message(2, ['text' => 'x']), W\Message::class),
            default => true,
        });
    }
}
