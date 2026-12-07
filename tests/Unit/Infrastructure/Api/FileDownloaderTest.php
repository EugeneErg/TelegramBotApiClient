<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Domain\Bot\BotToken;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\ApiEndpoint;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\FileDownloader;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\DownloadFailedException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\TransportException;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeHttpClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeNetworkException;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class FileDownloaderTest extends TestCase
{
    public function testDownloads(): void
    {
        $http = (new FakeHttpClient())->willReturn(new Response(200, [], 'bytes'));

        self::assertSame('bytes', $this->downloader($http)->download('photos/file 1.jpg'));
        self::assertSame('GET', $http->lastRequest()->getMethod());
        self::assertSame('https://api.telegram.org/file/bot' . Fixtures::TOKEN . '/photos/file%201.jpg', (string) $http->lastRequest()->getUri());
    }

    public function testHttpError(): void
    {
        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('HTTP 404');

        $this->downloader((new FakeHttpClient())->willReturn(new Response(404)))->download('a');
    }

    public function testNetworkErrorWithoutToken(): void
    {
        try {
            $this->downloader((new FakeHttpClient())->willReturn(new FakeNetworkException('fail ' . Fixtures::TOKEN)))->download('a');
            self::fail('Exception expected');
        } catch (TransportException $exception) {
            self::assertStringNotContainsString(Fixtures::TOKEN, $exception->getMessage());
        }
    }

    public function testLocalFilesOnlyWhenAllowed(): void
    {
        $http = (new FakeHttpClient())->willReturn(new Response(200, [], 'remote'));

        self::assertSame('remote', $this->downloader($http)->download(__FILE__));
        self::assertSame(file_get_contents(__FILE__), $this->downloader(new FakeHttpClient(), true)->download(__FILE__));
    }

    public function testMissingLocalFileFailsToDownload(): void
    {
        $this->expectException(DownloadFailedException::class);
        $this->expectExceptionMessage('Unable to read local file "/no/such/file".');

        $this->downloader(new FakeHttpClient(), true)->download('/no/such/file');
    }

    private function downloader(FakeHttpClient $http, bool $allowLocalFiles = false): FileDownloader
    {
        return new FileDownloader(new ApiEndpoint(BotToken::fromString(Fixtures::TOKEN)), $http, new Psr17Factory(), $allowLocalFiles);
    }
}
