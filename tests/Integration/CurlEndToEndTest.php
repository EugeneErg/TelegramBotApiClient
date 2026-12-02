<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Integration;

use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Application\Update\LongPolling;
use EugeneErg\TelegramBotApiClient\Domain\Exception\NotFoundException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TooManyRequestsException;
use EugeneErg\TelegramBotApiClient\Domain\Type\InputFile;
use EugeneErg\TelegramBotApiClient\Domain\Type\InputMediaPhoto;
use EugeneErg\TelegramBotApiClient\Infrastructure\BotFactory;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\TransportException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\CurlHttpTransport;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Runs the real cURL transport against a local fake Bot API server.
 */
#[RequiresPhpExtension('curl')]
final class CurlEndToEndTest extends TestCase
{
    /** @var resource|null */
    private static $server;

    private static string $baseUrl;

    public static function setUpBeforeClass(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $address = is_resource($socket) ? stream_socket_get_name($socket, false) : false;

        if (!is_string($address) || !is_resource($socket)) {
            throw new RuntimeException('Unable to find a free port.');
        }

        fclose($socket);
        self::$baseUrl = 'http://' . $address;

        $server = proc_open(
            [PHP_BINARY, '-S', $address, __DIR__ . '/Fixture/telegram-server.php'],
            [['pipe', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']],
            $pipes,
        );

        if (!is_resource($server)) {
            throw new RuntimeException('Unable to start the fake server.');
        }

        self::$server = $server;

        for ($attempt = 0; $attempt < 100; ++$attempt) {
            $connection = @fsockopen('127.0.0.1', (int) parse_url('tcp://' . $address, PHP_URL_PORT), $errno, $error, 0.1);

            if (is_resource($connection)) {
                fclose($connection);

                return;
            }

            usleep(50_000);
        }

        throw new RuntimeException('Fake server did not start.');
    }

    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$server)) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
    }

    public function testSendsJsonRequest(): void
    {
        $message = $this->bot()->sendMessage(text: 'Привет', chatId: 42);

        self::assertSame('Привет', $message->text);
        self::assertSame(42, $message->chat->id);
    }

    public function testUploadsFileWithMultipart(): void
    {
        $message = $this->bot()->sendPhoto(
            InputFile::fromContents(str_repeat('x', 2048), 'cat.jpg', 'image/jpeg'),
            chatId: 42,
            caption: 'Кот',
            hasSpoiler: true,
        );

        self::assertSame('cat.jpg:2048:Кот:true', $message->caption);
    }

    public function testUploadsAttachedFiles(): void
    {
        $messages = $this->bot()->sendMediaGroup(42, [
            new InputMediaPhoto(InputFile::fromContents('a', 'a.jpg')),
            new InputMediaPhoto('existing-file-id'),
            new InputMediaPhoto(InputFile::fromContents('b', 'b.jpg')),
        ]);

        self::assertSame(['a.jpg', 'existing-file-id', 'b.jpg'], array_map(static fn($message) => $message->caption, $messages));
    }

    public function testDownloadsFile(): void
    {
        self::assertSame('file contents', $this->bot()->downloadFile('file-id'));
    }

    public function testLongPolling(): void
    {
        $updates = (new LongPolling($this->bot(), timeout: 1))->poll();

        self::assertCount(1, $updates);
        self::assertSame('polled', $updates[0]->message?->text);
    }

    public function testApiErrors(): void
    {
        try {
            $this->bot()->getChat(42);
            self::fail('Exception expected');
        } catch (TooManyRequestsException $exception) {
            self::assertSame(3, $exception->getRetryAfter());
        }

        $this->expectException(NotFoundException::class);

        BotFactory::create(Fixtures::TOKEN, $this->transport(), self::$baseUrl . '/missing')->getMe();
    }

    public function testTimeoutIsReportedWithoutToken(): void
    {
        $bot = BotFactory::create(Fixtures::TOKEN, $this->transport(timeout: 0.5), self::$baseUrl);

        try {
            $bot->close();
            self::fail('Exception expected');
        } catch (TransportException $exception) {
            self::assertStringContainsString('cURL error 28', $exception->getMessage());
            self::assertStringNotContainsString(Fixtures::TOKEN, $exception->getMessage());
        }
    }

    public function testConnectionErrors(): void
    {
        $this->expectException(TransportException::class);

        BotFactory::create(Fixtures::TOKEN, $this->transport(), 'http://127.0.0.1:1')->getMe();
    }

    private function bot(): Bot
    {
        return BotFactory::create(Fixtures::TOKEN, $this->transport(), self::$baseUrl);
    }

    private function transport(float $timeout = 10.0): CurlHttpTransport
    {
        return new CurlHttpTransport($timeout, 2.0, [CURLOPT_NOPROXY => '*']);
    }
}
