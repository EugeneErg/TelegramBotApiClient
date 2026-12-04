<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Integration;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Exception\NotFoundException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TooManyRequestsException;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Photo;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Text;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\Album;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\DiceMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageReceived;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\DeliveryUnknownException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\RequestNotSentException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\CurlHttpClient;
use EugeneErg\TelegramBotApiClient\Telegram;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeSleeper;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * The whole stack against a local fake Bot API server: domain model, mapping,
 * serialization, PSR-7 requests and the bundled PSR-18 cURL client.
 */
#[RequiresPhpExtension('curl')]
final class TelegramEndToEndTest extends TestCase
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

    public function testDomainRoundTrip(): void
    {
        $bot = $this->telegram()->bot();

        self::assertSame('test_bot', $bot->me()->username?->value);

        $message = $bot->send(new TextMessage(MessageText::plain('Привет')), new ChatId(42));
        self::assertInstanceOf(Text::class, $message->content);
        self::assertSame('Привет', (string) $message->text());
        self::assertSame(42, $message->chat->id->value);
    }

    public function testUploads(): void
    {
        $bot = $this->telegram()->bot();

        $photo = $bot->send(new PhotoMessage(LocalFile::fromContents(str_repeat('x', 2048), 'cat.jpg', 'image/jpeg'), MessageText::plain('Кот'), hasSpoiler: true), new ChatId(42));
        self::assertSame('cat.jpg:2048:Кот:true', $this->caption($photo->content));

        $album = $bot->sendAlbum(new Album(
            new PhotoMessage(LocalFile::fromContents('a', 'a.jpg')),
            new PhotoMessage(new FileId('existing-file-id')),
            new PhotoMessage(LocalFile::fromContents('b', 'b.jpg')),
        ), new ChatId(42));

        self::assertSame(['a.jpg', 'existing-file-id', 'b.jpg'], array_map(fn($message): ?string => $this->caption($message->content), $album));
    }

    public function testDownload(): void
    {
        self::assertSame('file contents', $this->telegram()->bot()->download(new FileId('file-id')));
    }

    public function testLongPolling(): void
    {
        $updates = $this->telegram()->longPolling(Duration::seconds(1))->poll();

        self::assertCount(1, $updates);
        self::assertInstanceOf(MessageReceived::class, $updates[0]->event);
    }

    public function testFloodControlIsReportedWithoutWaitingByDefault(): void
    {
        $sleeper = new FakeSleeper();

        try {
            $this->telegram($sleeper)->bot()->send(new DiceMessage(), new ChatId(42));
            self::fail('Exception expected');
        } catch (TooManyRequestsException $exception) {
            self::assertSame(3, $exception->getRetryAfter()->seconds);
            self::assertSame([], $sleeper->slept);
        }
    }

    public function testFloodControlIsWaitedOutWhenRetriesAreEnabled(): void
    {
        $sleeper = new FakeSleeper();
        $telegram = Telegram::create(Fixtures::TOKEN, $this->httpClient(), baseUrl: self::$baseUrl, maxAttempts: 3, sleeper: $sleeper);

        try {
            $telegram->bot()->send(new DiceMessage(), new ChatId(42));
            self::fail('Exception expected');
        } catch (TooManyRequestsException $exception) {
            self::assertSame(3, $exception->getRetryAfter()->seconds);
            self::assertSame([3, 3], $sleeper->slept);
        }
    }

    public function testRawAccessAndErrors(): void
    {
        self::assertSame(123456, $this->telegram()->raw()->getMe()->id);

        $this->expectException(NotFoundException::class);
        Telegram::create(Fixtures::TOKEN, $this->httpClient(), baseUrl: self::$baseUrl . '/missing', sleeper: new FakeSleeper())->bot()->me();
    }

    public function testTimeoutDoesNotLeakToken(): void
    {
        $telegram = Telegram::create(Fixtures::TOKEN, $this->httpClient(0.5), baseUrl: self::$baseUrl, sleeper: new FakeSleeper());

        try {
            $telegram->raw()->close();
            self::fail('Exception expected');
        } catch (DeliveryUnknownException $exception) {
            self::assertStringContainsString('cURL error 28', $exception->getMessage());
            self::assertStringNotContainsString(Fixtures::TOKEN, $exception->getMessage());
        }
    }

    public function testRefusedConnectionMeansTheRequestWasNotSent(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($socket);
        $address = stream_socket_get_name($socket, false);
        fclose($socket);

        $telegram = Telegram::create(Fixtures::TOKEN, $this->httpClient(), baseUrl: 'http://' . $address, sleeper: new FakeSleeper());

        $this->expectException(RequestNotSentException::class);
        $telegram->raw()->close();
    }

    private function telegram(?FakeSleeper $sleeper = null): Telegram
    {
        return Telegram::create(Fixtures::TOKEN, $this->httpClient(), baseUrl: self::$baseUrl, sleeper: $sleeper ?? new FakeSleeper());
    }

    private function httpClient(float $timeout = 10.0): CurlHttpClient
    {
        $factory = new Psr17Factory();

        return new CurlHttpClient($factory, $factory, $timeout, 2.0, [CURLOPT_NOPROXY => '*']);
    }

    private function caption(object $content): ?string
    {
        return $content instanceof Photo ? $content->caption?->value : null;
    }
}
