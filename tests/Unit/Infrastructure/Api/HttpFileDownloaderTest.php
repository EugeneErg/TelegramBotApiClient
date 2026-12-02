<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Domain\ValueObject\BotToken;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\ApiEndpoint;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\HttpFileDownloader;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\TransportException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\HttpResponse;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeHttpTransport;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use PHPUnit\Framework\TestCase;

final class HttpFileDownloaderTest extends TestCase
{
    private ApiEndpoint $endpoint;

    protected function setUp(): void
    {
        $this->endpoint = new ApiEndpoint(BotToken::fromString(Fixtures::TOKEN));
    }

    public function testDownloadsFile(): void
    {
        $transport = (new FakeHttpTransport())->willReturn(new HttpResponse(200, 'bytes'));

        self::assertSame('bytes', (new HttpFileDownloader($this->endpoint, $transport))->download('photos/file_1.jpg'));
        self::assertSame('GET', $transport->lastRequest()->method);
        self::assertSame('https://api.telegram.org/file/bot' . Fixtures::TOKEN . '/photos/file_1.jpg', $transport->lastRequest()->url);
    }

    public function testFailsOnHttpError(): void
    {
        $transport = (new FakeHttpTransport())->willReturn(new HttpResponse(404, 'Not Found'));

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('Unable to download file "photos/x.jpg": HTTP 404.');

        (new HttpFileDownloader($this->endpoint, $transport))->download('photos/x.jpg');
    }

    public function testRedactsToken(): void
    {
        $transport = (new FakeHttpTransport())->willReturn(new TransportException('Failed ' . Fixtures::TOKEN));

        try {
            (new HttpFileDownloader($this->endpoint, $transport))->download('a');
            self::fail('Exception expected');
        } catch (TransportException $exception) {
            self::assertStringNotContainsString(Fixtures::TOKEN, $exception->getMessage());
        }
    }

    public function testLocalFilesRequireOptIn(): void
    {
        $transport = (new FakeHttpTransport())->willReturn(new HttpResponse(200, 'remote'));

        self::assertSame('remote', (new HttpFileDownloader($this->endpoint, $transport))->download(__FILE__));
        self::assertSame(
            file_get_contents(__FILE__),
            (new HttpFileDownloader($this->endpoint, new FakeHttpTransport(), true))->download(__FILE__),
        );
    }

    public function testMissingLocalFile(): void
    {
        $this->expectException(TransportException::class);

        (new HttpFileDownloader($this->endpoint, new FakeHttpTransport(), true))->download('/missing/file');
    }
}
