<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Http;

use EugeneErg\TelegramBotApiClient\Infrastructure\Http\MultipartFormData;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputFile;
use PHPUnit\Framework\TestCase;

final class MultipartFormDataTest extends TestCase
{
    public function testBuildsBody(): void
    {
        $multipart = new MultipartFormData(
            ['chat_id' => '42', 'caption' => 'Привет'],
            ['photo' => InputFile::fromContents('JPEG', 'cat.jpg', 'image/jpeg')],
            'BOUNDARY',
        );

        self::assertSame('multipart/form-data; boundary=BOUNDARY', $multipart->contentType());
        self::assertSame(
            "--BOUNDARY\r\n"
            . "Content-Disposition: form-data; name=\"chat_id\"\r\n\r\n42\r\n"
            . "--BOUNDARY\r\n"
            . "Content-Disposition: form-data; name=\"caption\"\r\n\r\nПривет\r\n"
            . "--BOUNDARY\r\n"
            . "Content-Disposition: form-data; name=\"photo\"; filename=\"cat.jpg\"\r\n"
            . "Content-Type: image/jpeg\r\n\r\nJPEG\r\n"
            . "--BOUNDARY--\r\n",
            $multipart->body(),
        );
    }

    public function testGeneratesRandomBoundary(): void
    {
        $first = new MultipartFormData([], []);
        $second = new MultipartFormData([], []);

        self::assertNotSame($first->boundary, $second->boundary);
        self::assertStringStartsWith('----TelegramBotApiClient', $first->boundary);
    }

    public function testEscapesFieldNames(): void
    {
        $body = (new MultipartFormData(["a\"b\r\nc" => 'v'], [], 'B'))->body();

        self::assertStringContainsString('name="a%22b%0D%0Ac"', $body);
    }
}
