<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Testing;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Channel;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\Chat\PrivateChat;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Supergroup;
use EugeneErg\TelegramBotApiClient\Domain\Exception\ForbiddenException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TooManyRequestsException;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\CallbackButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Text;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\Album;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PollMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Sender\UserSender;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarsInvoice;
use EugeneErg\TelegramBotApiClient\Domain\Update\CallbackQueryReceived;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageEdited;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageReceived;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\DownloadFailedException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Hydrator;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Schema;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use EugeneErg\TelegramBotApiClient\Testing\WireFaker;
use LogicException;
use PHPUnit\Framework\TestCase;

final class FakeTelegramTest extends TestCase
{
    public function testAnswersAndRecordsCalls(): void
    {
        $fake = new FakeTelegram();
        $bot = $fake->telegram()->bot();

        $sent = $bot->send(TextMessage::plain('Hi'), 42);

        self::assertInstanceOf(Text::class, $sent->content);
        self::assertSame('Hi', (string) $sent->content->text);
        self::assertSame(42, $sent->chat->id->value);
        self::assertSame(['chat_id' => 42, 'text' => 'Hi'], $fake->lastCall('sendMessage')->parameters);
        self::assertCount(1, $fake->calls());
    }

    public function testCommonCallsWorkOutOfTheBox(): void
    {
        $fake = new FakeTelegram();
        $bot = $fake->telegram()->bot();

        $bot->me();
        $bot->send(TextMessage::plain('Hi'), new ChatUsername('@channel'));
        $bot->send(PollMessage::regular('Lunch?', 'Pizza', 'Sushi'), 42);
        $bot->chat(-100)->info();
        $bot->chat(-100)->member(7);
        $bot->chat(-100)->administrators();
        $bot->stars()->balance();
        $bot->gifts()->available();
        $album = $bot->sendAlbum(new Album(new PhotoMessage(new FileId('a')), new PhotoMessage(new FileId('b'))), 42);

        self::assertCount(2, $album);
        self::assertSame(['getMe', 'sendMessage', 'sendPoll', 'getChat', 'getChatMember', 'getChatAdministrators', 'getMyStarBalance', 'getAvailableGifts', 'sendMediaGroup'], array_map(static fn($call): string => $call->method, $fake->calls()));
    }

    public function testEveryMethodGetsAResultOfItsType(): void
    {
        $schema = Schema::bundled();
        $hydrator = new Hydrator($schema);
        $faker = new WireFaker($schema);

        foreach ($schema->methodNames() as $method) {
            $type = $schema->methodResult($method);
            self::assertNotNull($type);
            $hydrator->hydrate(json_decode(json_encode($faker->default($type), JSON_THROW_ON_ERROR), true), $type, $method);
        }

        self::assertCount(194, $schema->methodNames());
    }

    public function testRecordsUploads(): void
    {
        $fake = new FakeTelegram();
        $fake->telegram()->bot()->send(new PhotoMessage(LocalFile::fromContents('jpeg bytes', 'cat.jpg', 'image/jpeg'), 'Cat'), 42);

        $call = $fake->lastCall('sendPhoto');
        self::assertSame('Cat', $call->parameter('caption'));
        self::assertSame(42, $call->parameter('chat_id'));
        self::assertSame('jpeg bytes', $call->upload('photo')->contents);
        self::assertSame('cat.jpg', $call->upload('photo')->filename);
    }

    public function testReturnsWhatItIsTold(): void
    {
        $fake = (new FakeTelegram())->willReturn('getMe', ['id' => 77, 'is_bot' => true, 'first_name' => 'Helper', 'username' => 'helper_bot']);

        $me = $fake->telegram()->bot()->me();

        self::assertSame(77, $me->id->value);
        self::assertSame('helper_bot', $me->username?->value);
        self::assertNotSame(77, $fake->telegram()->bot()->me()->id->value, 'a queued result is used once');
    }

    public function testFailsAsTelegramWould(): void
    {
        $fake = (new FakeTelegram())
            ->willFail('sendMessage', 403, 'Forbidden: bot was blocked by the user')
            ->willFail('sendMessage', 429, 'Too Many Requests: retry after 5', retryAfter: 5);
        $bot = $fake->telegram()->bot();

        try {
            $bot->send(TextMessage::plain('Hi'), 42);
            self::fail('Exception expected');
        } catch (ForbiddenException $exception) {
            self::assertStringContainsString('blocked', $exception->getMessage());
        }

        try {
            $bot->send(TextMessage::plain('Hi'), 42);
            self::fail('Exception expected');
        } catch (TooManyRequestsException $exception) {
            self::assertSame(5, $exception->getRetryAfter()->seconds);
        }

        self::assertCount(2, $fake->calls('sendMessage'));
    }

    public function testDownloads(): void
    {
        $fake = (new FakeTelegram())->withFile('doc-1', 'file contents');

        self::assertSame('file contents', $fake->telegram()->bot()->download(new FileId('doc-1')));
    }

    public function testBuildsUpdates(): void
    {
        $fake = new FakeTelegram();

        $start = $fake->textMessage('/start ref-42', userId: 5);
        self::assertInstanceOf(MessageReceived::class, $start->event);
        self::assertTrue($start->event->message->isCommand('start'));
        self::assertSame('ref-42', $start->event->message->command()?->arguments);
        self::assertSame(5, $start->event->message->chat->id->value);

        $press = $fake->callbackQuery('count:1');
        self::assertInstanceOf(CallbackQueryReceived::class, $press->event);
        self::assertSame('count:1', $press->event->query->data()?->value);

        $edited = $fake->update(['edited_message' => ['text' => 'fixed']]);
        self::assertInstanceOf(MessageEdited::class, $edited->event);
    }

    public function testUpdatesLookLikeTelegrams(): void
    {
        $fake = new FakeTelegram();

        $private = $fake->textMessage('hi');
        self::assertInstanceOf(MessageReceived::class, $private->event);
        $message = $private->event->message;
        self::assertInstanceOf(PrivateChat::class, $message->chat);
        self::assertSame(1001, $message->chat->id->value);
        self::assertInstanceOf(UserSender::class, $message->sender);
        self::assertSame(1001, $message->sender->user->id->value);
        self::assertFalse($message->sender->user->isBot);
        self::assertFalse($message->isCommand('hi'));
        self::assertEqualsWithDelta(time(), $message->date->getTimestamp(), 5);

        $group = $fake->textMessage('/stats@my_bot now', userId: 5, chatId: -100);
        self::assertInstanceOf(MessageReceived::class, $group->event);
        self::assertInstanceOf(Supergroup::class, $group->event->message->chat);
        self::assertSame(-100, $group->event->message->chat->id->value);
        self::assertSame('now', $group->event->message->command()?->arguments);
        self::assertNotSame($private->id->value, $group->id->value);
        self::assertNotSame($message->id->value, $group->event->message->id->value);

        $press = $fake->callbackQuery('x', userId: 5, chatId: -100);
        self::assertInstanceOf(CallbackQueryReceived::class, $press->event);
        $query = $press->event->query;
        self::assertSame(5, $query->from->id->value);
        self::assertSame('instance--100', $query->chatInstance);
        $another = $fake->callbackQuery('x')->event;
        self::assertInstanceOf(CallbackQueryReceived::class, $another);
        self::assertNotSame($query->id->value, $another->query->id->value);
        self::assertSame('instance-1001', $another->query->chatInstance);
        $pressed = $query->origin;
        self::assertInstanceOf(Message::class, $pressed);
        self::assertSame(-100, $pressed->chat->id->value);
        self::assertInstanceOf(UserSender::class, $pressed->sender);
        self::assertTrue($pressed->sender->user->isBot);
    }

    public function testSentMessagesLandInTheRightKindOfChat(): void
    {
        $fake = new FakeTelegram();
        $bot = $fake->telegram()->bot();

        self::assertInstanceOf(PrivateChat::class, $bot->send(TextMessage::plain('a'), 42)->chat);
        self::assertInstanceOf(Supergroup::class, $bot->send(TextMessage::plain('a'), -100)->chat);
        $channel = $bot->send(TextMessage::plain('a'), new ChatUsername('@news'))->chat;
        self::assertInstanceOf(Channel::class, $channel);
        self::assertSame('news', $channel->username?->value);
        self::assertSame($fake->telegram(), $fake->telegram(), 'one client per fake');
    }

    public function testFiltersCallsByMethod(): void
    {
        $fake = new FakeTelegram();
        $bot = $fake->telegram()->bot();
        $bot->me();
        $bot->send(TextMessage::plain('a'), 42);
        $bot->me();

        self::assertCount(3, $fake->calls());
        self::assertSame(['getMe', 'getMe'], array_map(static fn($call): string => $call->method, $fake->calls('getMe')));
    }

    public function testMissingFileFailsToDownload(): void
    {
        $this->expectException(DownloadFailedException::class);

        (new FakeTelegram())->telegram()->bot()->download(new FileId('nothing'));
    }

    public function testInlineMessageEditsReturnNoMessage(): void
    {
        $fake = new FakeTelegram();

        self::assertNull($fake->telegram()->bot()->editText(new InlineMessageId('inline-1'), 'new'));
        self::assertSame('inline-1', $fake->lastCall('editMessageText')->parameter('inline_message_id'));
    }

    public function testUploadsKeepTypedParameters(): void
    {
        $fake = new FakeTelegram();
        $fake->telegram()->bot()->send(
            new PhotoMessage(LocalFile::fromContents('jpeg', 'cat.jpg', 'image/jpeg'), 'Cat', captionAboveMedia: true),
            42,
            InlineKeyboard::singleButton(new CallbackButton('Ok', 'ok')),
        );

        $call = $fake->lastCall('sendPhoto');
        self::assertTrue($call->parameter('show_caption_above_media'));
        self::assertSame(['inline_keyboard' => [[['text' => 'Ok', 'callback_data' => 'ok']]]], $call->parameter('reply_markup'));
    }

    public function testMethodsAnsweringAStringGetAUsableOne(): void
    {
        $bot = (new FakeTelegram())->telegram()->bot();

        self::assertStringStartsWith('https://t.me/', $bot->chat(-100)->replacePrimaryInviteLink());
        self::assertStringStartsWith('https://t.me/', $bot->createInvoiceLink(StarsInvoice::create('T', 'D', 'p', 5))->value);
        self::assertSame(987654321, $bot->managedBot(9)->token()->botId());
    }

    public function testRejectsUnknownMethods(): void
    {
        $this->expectException(LogicException::class);
        (new FakeTelegram())->willReturn('sendHologram', true);
    }

    public function testExplainsMissingCalls(): void
    {
        $this->expectExceptionMessage('sendMessage was not called.');
        (new FakeTelegram())->lastCall('sendMessage');
    }
}
