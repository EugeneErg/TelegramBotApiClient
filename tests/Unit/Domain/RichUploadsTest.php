<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\AnimationMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\AudioMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\DocumentMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VideoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VoiceMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Details;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Gallery;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\GalleryKind;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\MediaEmbed;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Quotation;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMedia;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\PlainText;
use PHPUnit\Framework\TestCase;

/**
 * Media of a rich message is on Telegram only when every one of its files is, thumbnails and covers too.
 */
final class RichUploadsTest extends TestCase
{
    public function testEveryFileOfTheMediaCounts(): void
    {
        $id = new FileId('f');
        $local = LocalFile::fromContents('x', 'a.jpg');

        self::assertTrue(RichMedia::storedOnTelegram(new PhotoMessage($id)));
        self::assertTrue(RichMedia::storedOnTelegram(new VoiceMessage($id)));
        self::assertFalse(RichMedia::storedOnTelegram(new VoiceMessage($local)));
        self::assertTrue(RichMedia::storedOnTelegram(new VideoMessage($id)));
        self::assertFalse(RichMedia::storedOnTelegram(new VideoMessage($id, thumbnail: $local)));
        self::assertFalse(RichMedia::storedOnTelegram(new VideoMessage($id, cover: $local)));
        self::assertFalse(RichMedia::storedOnTelegram(new AnimationMessage($id, thumbnail: $local)));
        self::assertTrue(RichMedia::storedOnTelegram(new AudioMessage($id)));
        self::assertFalse(RichMedia::storedOnTelegram(new AudioMessage($id, thumbnail: $local)));
        self::assertTrue(RichMedia::storedOnTelegram(new DocumentMessage($id)));
        self::assertFalse(RichMedia::storedOnTelegram(new DocumentMessage($id, thumbnail: $local)));
    }

    public function testNestedBlocksAreSearchedForUploads(): void
    {
        $upload = new MediaEmbed(new PhotoMessage(LocalFile::fromContents('x', 'a.jpg')));
        $stored = new MediaEmbed(new PhotoMessage(new FileId('f')));
        $text = new PlainText('t');

        foreach ([
            new Quotation([$upload]),
            new Gallery(GalleryKind::cases()[0], [$upload]),
            new Details($text, [$upload]),
        ] as $container) {
            self::assertTrue(RichMessage::blocks([$container])->uploadsFiles(), $container::class);
        }

        self::assertFalse(RichMessage::blocks([new Quotation([$stored]), new Details($text, [$stored])])->uploadsFiles());
    }
}
