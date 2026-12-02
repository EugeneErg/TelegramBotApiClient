<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputFile;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class InputFileTest extends TestCase
{
    public function testFromPathReadsLazily(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'tg');
        self::assertIsString($path);
        file_put_contents($path, 'photo-bytes');

        try {
            $file = InputFile::fromPath($path, 'cat.jpg', 'image/jpeg');
            file_put_contents($path, 'changed');

            self::assertSame('cat.jpg', $file->filename());
            self::assertSame('image/jpeg', $file->mimeType());
            self::assertSame('changed', $file->contents());
        } finally {
            unlink($path);
        }
    }

    public function testFromPathUsesBasenameByDefault(): void
    {
        $file = InputFile::fromPath(__FILE__);

        self::assertSame('InputFileTest.php', $file->filename());
        self::assertSame('application/octet-stream', $file->mimeType());
    }

    public function testFromPathRejectsMissingFile(): void
    {
        $this->expectException(InvalidArgumentException::class);

        InputFile::fromPath('/definitely/missing/file');
    }

    public function testFromContents(): void
    {
        $file = InputFile::fromContents('data', 'report.txt', 'text/plain');

        self::assertSame('data', $file->contents());
        self::assertSame('report.txt', $file->filename());
    }

    public function testFromStreamCanBeReadRepeatedly(): void
    {
        $stream = fopen('php://memory', 'r+b');
        self::assertIsResource($stream);
        fwrite($stream, 'stream-data');

        $file = InputFile::fromStream($stream, 'a.bin');

        self::assertSame('stream-data', $file->contents());
        self::assertSame('stream-data', $file->contents());
    }

    public function testRejectsNonStream(): void
    {
        $this->expectException(InvalidArgumentException::class);

        InputFile::fromStream('not a stream', 'a.bin'); // @phpstan-ignore argument.type (runtime validation is tested)
    }

    public function testRejectsFilenameThatBreaksHeaders(): void
    {
        $this->expectException(InvalidArgumentException::class);

        InputFile::fromContents('x', "evil\"\r\nX-Header: 1");
    }
}
