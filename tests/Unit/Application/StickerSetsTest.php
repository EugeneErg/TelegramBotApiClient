<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\File\MaskPosition;
use EugeneErg\TelegramBotApiClient\Domain\File\RemoteFile;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerFormat;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerKind;
use EugeneErg\TelegramBotApiClient\Domain\Sticker\NewSticker;
use EugeneErg\TelegramBotApiClient\Domain\Sticker\StickerSetName;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class StickerSetsTest extends TestCase
{
    private const STICKER = ['file_id' => 'f1', 'file_unique_id' => 'u1', 'type' => 'regular', 'width' => 512, 'height' => 512, 'is_animated' => false, 'is_video' => false, 'emoji' => '🙂'];

    public function testReadsSet(): void
    {
        $client = new FakeRawClient(static fn(): W\StickerSet => Wire::hydrate([
            'name' => 'cats_by_my_bot', 'title' => 'Cats', 'sticker_type' => 'regular', 'stickers' => [self::STICKER],
        ], W\StickerSet::class));

        $set = Gateways::bot($client)->stickers()->get('cats_by_my_bot');

        self::assertSame('Cats', $set->title);
        self::assertSame(StickerKind::Regular, $set->kind);
        self::assertSame('f1', $set->stickers[0]->file->id->value);
    }

    public function testCreatesAndEditsSet(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $stickers = Gateways::bot($client)->stickers();
        $sticker = new NewSticker(new FileId('f1'), StickerFormat::Static, ['🙂'], ['smile']);

        $stickers->create(42, 'cats_by_my_bot', 'Cats', [$sticker]);
        $stickers->create(42, 'emoji_by_my_bot', 'Emoji', [new NewSticker(new RemoteFile('https://e.com/a.webp'), StickerFormat::Static, ['🙂'])], StickerKind::CustomEmoji, needsRepainting: true);
        $stickers->add(42, 'cats_by_my_bot', $sticker);
        $stickers->move(new FileId('f1'), 0);
        $stickers->setEmoji(new FileId('f1'), '🙂', '😀');
        $stickers->setKeywords(new FileId('f1'));
        $stickers->setMaskPosition(new FileId('f1'), new MaskPosition('eyes', 0.1, 0.2, 1.5));
        $stickers->rename('cats_by_my_bot', 'Cute cats');
        $stickers->removeThumbnail('cats_by_my_bot', 42);
        $stickers->setCustomEmojiThumbnail('emoji_by_my_bot', new CustomEmojiId('e1'));
        $stickers->delete(new StickerSetName('cats_by_my_bot'));

        self::assertEquals([
            new M\CreateNewStickerSet(42, 'cats_by_my_bot', 'Cats', [new W\InputSticker('f1', 'static', ['🙂'], keywords: ['smile'])]),
            new M\CreateNewStickerSet(42, 'emoji_by_my_bot', 'Emoji', [new W\InputSticker('https://e.com/a.webp', 'static', ['🙂'])], 'custom_emoji', true),
            new M\AddStickerToSet(42, 'cats_by_my_bot', new W\InputSticker('f1', 'static', ['🙂'], keywords: ['smile'])),
            new M\SetStickerPositionInSet('f1', 0),
            new M\SetStickerEmojiList('f1', ['🙂', '😀']),
            new M\SetStickerKeywords('f1', []),
            new M\SetStickerMaskPosition('f1', new W\MaskPosition('eyes', 0.1, 0.2, 1.5)),
            new M\SetStickerSetTitle('cats_by_my_bot', 'Cute cats'),
            new M\SetStickerSetThumbnail('cats_by_my_bot', 42, 'static'),
            new M\SetCustomEmojiStickerSetThumbnail('emoji_by_my_bot', 'e1'),
            new M\DeleteStickerSet('cats_by_my_bot'),
        ], $client->calls);
    }

    public function testUploadsFile(): void
    {
        $client = new FakeRawClient(static fn(): W\File => new W\File('f9', 'u9', 100));

        $info = Gateways::bot($client)->stickers()->upload(42, LocalFile::fromContents('png', 'a.png'), StickerFormat::Static);

        self::assertSame('f9', $info->id->value);
        $call = $client->lastCall();
        self::assertInstanceOf(M\UploadStickerFile::class, $call);
        self::assertSame('static', $call->stickerFormat);
    }

    public function testValidation(): void
    {
        $stickers = Gateways::bot(new FakeRawClient(static fn(): bool => true))->stickers();
        $sticker = new NewSticker(new FileId('f1'), StickerFormat::Static, ['🙂']);

        foreach ([
            static fn() => new StickerSetName('1cats'),
            static fn() => new StickerSetName('cats__by_bot'),
            static fn() => new NewSticker(new FileId('f1'), StickerFormat::Static, ['🙂'], [str_repeat('a', 65)]),
            static fn() => new NewSticker(new FileId('f1'), StickerFormat::Static, ['🙂'], ['k'], new MaskPosition('eyes', 0, 0, 1)),
            static fn() => $stickers->create(42, 'cats_by_my_bot', '', [$sticker]),
            static fn() => $stickers->create(42, 'cats_by_my_bot', 'Cats', [$sticker], needsRepainting: true),
            static fn() => $stickers->move(new FileId('f1'), -1),
        ] as $call) {
            try {
                $call();
                self::fail('Expected an exception.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
