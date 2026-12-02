<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\PaidMedia;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\PaidMediaPhoto;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\PaidMediaPreview;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PaidMediaMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PaidPhoto;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PaidVideo;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Update\PaidMediaPurchased;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PaidMediaTest extends TestCase
{
    public function testSendsAndReceivesPaidMedia(): void
    {
        $client = new FakeRawClient(static fn(): W\Message => Wire::hydrate(Fixtures::message(1, [
            'paid_media' => ['star_count' => 50, 'paid_media' => [['type' => 'preview', 'width' => 100, 'height' => 100, 'duration' => 10]]],
            'caption' => 'Секрет',
        ]), W\Message::class));

        $sent = Gateways::bot($client)->send(new PaidMediaMessage(50, [new PaidPhoto(new FileId('p')), new PaidVideo(new FileId('v'), Duration::seconds(10))], 'Секрет', payload: 'post-1'), 42);

        self::assertInstanceOf(PaidMedia::class, $sent->content);
        self::assertFalse($sent->content->isPurchased());
        self::assertInstanceOf(PaidMediaPreview::class, $sent->content->items[0]);
        self::assertSame('Секрет', $sent->content->caption?->value);
        self::assertEquals(new M\SendPaidMedia(
            chatId: 42,
            starCount: 50,
            media: [new W\InputPaidMediaPhoto('p'), new W\InputPaidMediaVideo('v', duration: 10)],
            payload: 'post-1',
            caption: 'Секрет',
        ), $client->lastCall());
    }

    public function testPurchasedMedia(): void
    {
        $content = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['paid_media' => [
            'star_count' => 50, 'paid_media' => [['type' => 'photo', 'photo' => [['file_id' => 'p', 'file_unique_id' => 'u', 'width' => 1, 'height' => 1]]]],
        ]]), W\Message::class))->content;

        self::assertInstanceOf(PaidMedia::class, $content);
        self::assertTrue($content->isPurchased());
        self::assertInstanceOf(PaidMediaPhoto::class, $content->items[0]);

        $update = Mappers::updates()->update(Wire::hydrate(['update_id' => 1, 'purchased_paid_media' => ['from' => Fixtures::user(), 'paid_media_payload' => 'post-1']], W\Update::class));
        self::assertInstanceOf(PaidMediaPurchased::class, $update->event);
        self::assertSame('post-1', $update->event->payload);
    }

    public function testLimits(): void
    {
        foreach ([
            static fn() => new PaidMediaMessage(0, [new PaidPhoto(new FileId('p'))]),
            static fn() => new PaidMediaMessage(25001, [new PaidPhoto(new FileId('p'))]),
            static fn() => new PaidMediaMessage(1, array_fill(0, 11, new PaidPhoto(new FileId('p')))),
            static fn() => new PaidMediaMessage(1, [new PaidPhoto(new FileId('p'))], payload: str_repeat('a', 129)),
        ] as $create) {
            try {
                $create();
                self::fail('Expected an exception.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
