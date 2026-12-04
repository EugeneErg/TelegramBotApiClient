<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Testing;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\Exception\ForbiddenException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TooManyRequestsException;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Text;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\Album;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PollMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Update\CallbackQueryReceived;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageEdited;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageReceived;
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
            self::assertSame(5, $exception->getRetryAfterSeconds());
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
