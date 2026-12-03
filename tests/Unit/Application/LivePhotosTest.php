<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\LivePhoto;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\PaidMedia;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\PaidMediaLivePhoto;
use EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral\Ephemeral;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\Album;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\LivePhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PaidLivePhoto;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PaidMediaMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\TestCase;

final class LivePhotosTest extends TestCase
{
    private const LIVE = ['file_id' => 'lp', 'file_unique_id' => 'ulp', 'width' => 640, 'height' => 480, 'duration' => 3];

    public function testSendingAndReceiving(): void
    {
        $client = new FakeRawClient(static fn(MethodInterface $method): mixed => $method instanceof M\SendLivePhoto
            ? Wire::hydrate(Fixtures::message(1, ['live_photo' => self::LIVE + ['photo' => [Fixtures::photoSize('still', 640)]], 'caption' => 'Живое', 'has_media_spoiler' => true]), W\Message::class)
            : true);

        $sent = Gateways::bot($client)->send(
            new LivePhotoMessage(LocalFile::fromContents('mp4', 'live.mp4', 'video/mp4'), new FileId('still'), 'Живое', hasSpoiler: true),
            new ChatId(42),
            options: (new SendOptions())->ephemeral(Ephemeral::for(7)),
        );

        $call = $client->lastCall();
        self::assertInstanceOf(M\SendLivePhoto::class, $call);
        self::assertInstanceOf(W\InputFile::class, $call->livePhoto);
        self::assertSame('still', $call->photo);
        self::assertSame('Живое', $call->caption);
        self::assertTrue($call->hasSpoiler);
        self::assertEquals(new W\EphemeralMessageParameters(7), $call->ephemeralMessageParameters);

        self::assertInstanceOf(LivePhoto::class, $sent->content);
        self::assertSame(3, $sent->content->livePhoto->duration->seconds);
        self::assertSame('still', $sent->content->livePhoto->photo?->largest()->file->id->value);
        self::assertTrue($sent->content->hasSpoiler);
    }

    public function testAlbumsEditsAndPaidMedia(): void
    {
        $client = new FakeRawClient(static fn(MethodInterface $method): mixed => match (true) {
            $method instanceof M\SendMediaGroup => [Wire::hydrate(Fixtures::message(1, ['photo' => [Fixtures::photoSize('p', 90)]]), W\Message::class)],
            $method instanceof M\SendPaidMedia, $method instanceof M\EditMessageMedia => Wire::hydrate(Fixtures::message(2, ['text' => 'x']), W\Message::class),
            default => true,
        });
        $bot = Gateways::bot($client);
        $live = new LivePhotoMessage(new FileId('v'), new FileId('p'));

        $bot->sendAlbum(new Album($live, new PhotoMessage(new FileId('p2'))), new ChatId(42));
        $album = $client->lastCall();
        self::assertInstanceOf(M\SendMediaGroup::class, $album);
        self::assertEquals(new W\InputMediaLivePhoto('v', 'p'), $album->media[0]);

        $bot->editMedia(new ChatMessage(new ChatId(42), new MessageId(2)), $live);
        $edit = $client->lastCall();
        self::assertInstanceOf(M\EditMessageMedia::class, $edit);
        self::assertEquals(new W\InputMediaLivePhoto('v', 'p'), $edit->media);

        $bot->send(new PaidMediaMessage(10, [new PaidLivePhoto(new FileId('v'), new FileId('p'))]), new ChatId(42));
        $paid = $client->lastCall();
        self::assertInstanceOf(M\SendPaidMedia::class, $paid);
        self::assertEquals([new W\InputPaidMediaLivePhoto('v', 'p')], $paid->media);

        $received = Mappers::messages()->message(Wire::hydrate(Fixtures::message(3, ['paid_media' => [
            'star_count' => 10,
            'paid_media' => [['type' => 'live_photo', 'live_photo' => self::LIVE]],
        ]]), W\Message::class))->content;
        self::assertInstanceOf(PaidMedia::class, $received);
        self::assertInstanceOf(PaidMediaLivePhoto::class, $received->items[0]);
    }
}
