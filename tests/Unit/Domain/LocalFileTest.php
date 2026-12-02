<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\FileInfo;
use EugeneErg\TelegramBotApiClient\Domain\File\FileUniqueId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\File\PhotoSize;
use EugeneErg\TelegramBotApiClient\Domain\File\PhotoSizes;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class LocalFileTest extends TestCase
{
    public function testSources(): void
    {
        $stream = fopen('php://memory', 'r+b');
        self::assertIsResource($stream);
        fwrite($stream, 'stream');

        self::assertSame('LocalFileTest.php', LocalFile::fromPath(__FILE__)->filename);
        self::assertSame('data', LocalFile::fromContents('data', 'a.txt')->contents());
        self::assertSame('stream', LocalFile::fromStream($stream, 'a.bin')->contents());
    }

    public function testRejectsMissingFile(): void
    {
        $this->expectException(InvalidArgumentException::class);

        LocalFile::fromPath('/missing/file');
    }

    public function testRejectsHeaderInjection(): void
    {
        $this->expectException(InvalidArgumentException::class);

        LocalFile::fromContents('x', "a\"\r\nX: 1");
    }

    public function testPhotoSizesAreOrdered(): void
    {
        $size = static fn(string $id, int $width): PhotoSize => new PhotoSize(new FileInfo(new FileId($id), new FileUniqueId($id)), $width, $width);
        $sizes = new PhotoSizes($size('large', 800), $size('small', 90), $size('medium', 320));

        self::assertSame('small', $sizes->smallest()->file->id->value);
        self::assertSame('large', $sizes->largest()->file->id->value);
        self::assertCount(3, $sizes);
    }
}
