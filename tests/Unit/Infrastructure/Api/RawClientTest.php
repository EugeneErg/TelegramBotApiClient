<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Domain\Exception\ForbiddenException;
use EugeneErg\TelegramBotApiClient\Domain\ValueObject\BotToken;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\ApiEndpoint;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\HttpRawClient;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\RequestBuilder;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\ResponseDecoder;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\DeliveryUnknownException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\RequestNotSentException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\SerializationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\TransportException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\CurlConnectionException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetMe;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendPhoto;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputFile;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\Message;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Hydrator;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeHttpClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeNetworkException;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\MemoryLogger;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Request;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class RawClientTest extends TestCase
{
    private FakeHttpClient $http;

    private HttpRawClient $client;

    private MemoryLogger $logger;

    protected function setUp(): void
    {
        $token = BotToken::fromString(Fixtures::TOKEN);
        $factory = new Psr17Factory();
        $this->logger = new MemoryLogger();
        $this->http = new FakeHttpClient();
        $this->client = new HttpRawClient(
            new RequestBuilder(new ApiEndpoint($token), new Normalizer(Wire::schema()), $factory, $factory),
            $this->http,
            new ResponseDecoder(Wire::schema(), new Hydrator(Wire::schema())),
            $token,
            $this->logger,
        );
    }

    public function testJsonRequest(): void
    {
        $this->http->willReturnJson(['ok' => true, 'result' => Fixtures::message(3, ['text' => 'Привет'])]);

        $message = $this->client->call(new SendMessage(text: 'Привет / hi', chatId: 42));

        $request = $this->http->lastRequest();
        self::assertInstanceOf(Message::class, $message);
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://api.telegram.org/bot' . Fixtures::TOKEN . '/sendMessage', (string) $request->getUri());
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame('{"chat_id":42,"text":"Привет / hi"}', (string) $request->getBody());
        self::assertSame('debug', $this->logger->records[0]['level']);
        self::assertSame('sendMessage', $this->logger->records[0]['context']['method']);
    }

    public function testEmptyParametersAreAnObject(): void
    {
        $this->http->willReturnJson(['ok' => true, 'result' => Fixtures::botInfo()]);

        $this->client->call(new GetMe());

        self::assertSame('{}', (string) $this->http->lastRequest()->getBody());
    }

    public function testMultipartRequest(): void
    {
        $this->http->willReturnJson(['ok' => true, 'result' => Fixtures::message()]);

        $this->client->call(new SendPhoto(InputFile::fromContents('JPEG', 'cat.jpg', 'image/jpeg'), chatId: 42, hasSpoiler: true));

        $request = $this->http->lastRequest();
        $body = (string) $request->getBody();
        self::assertStringStartsWith('multipart/form-data; boundary=', $request->getHeaderLine('Content-Type'));
        self::assertStringContainsString("name=\"chat_id\"\r\n\r\n42\r\n", $body);
        self::assertStringContainsString("name=\"has_spoiler\"\r\n\r\ntrue\r\n", $body);
        self::assertStringContainsString("filename=\"cat.jpg\"\r\nContent-Type: image/jpeg\r\n\r\nJPEG\r\n", $body);
    }

    public function testUnreadableUploadIsReported(): void
    {
        $this->expectException(SerializationException::class);

        $this->client->call(new SendPhoto(InputFile::lazy(static fn(): string => throw new RuntimeException('gone'), 'a.jpg'), chatId: 1));
    }

    public function testApiErrorsAreLogged(): void
    {
        $this->http->willReturnJson(['ok' => false, 'error_code' => 403, 'description' => 'Forbidden: bot was blocked by the user'], 403);

        try {
            $this->client->call(new GetMe());
            self::fail('Exception expected');
        } catch (ForbiddenException) {
            self::assertSame('warning', $this->logger->records[0]['level']);
            self::assertSame(403, $this->logger->records[0]['context']['error_code']);
        }
    }

    public function testTransportErrorsDoNotLeakToken(): void
    {
        $this->http->willReturn(new FakeNetworkException('Could not connect to https://api.telegram.org/bot' . Fixtures::TOKEN . '/getMe'));

        try {
            $this->client->call(new GetMe());
            self::fail('Exception expected');
        } catch (TransportException $exception) {
            self::assertStringNotContainsString(Fixtures::TOKEN, $exception->getMessage());
            self::assertNull($exception->getPrevious());
            self::assertStringNotContainsString(Fixtures::TOKEN, json_encode($this->logger->records, JSON_THROW_ON_ERROR));
        }
    }

    public function testTransportErrorsSayWhetherTheRequestWasSent(): void
    {
        $request = new Request('POST', 'https://api.telegram.org/bot' . Fixtures::TOKEN . '/close');

        $this->http->willReturn(new CurlConnectionException('cURL error 7: Failed to connect', $request));
        $this->assertTransportFailure(RequestNotSentException::class);

        $this->http->willReturn(new FakeNetworkException('Connection reset by peer'));
        $this->assertTransportFailure(DeliveryUnknownException::class);
    }

    /**
     * @param class-string<TransportException> $expected
     */
    private function assertTransportFailure(string $expected): void
    {
        try {
            $this->client->call(new GetMe());
            self::fail('Exception expected');
        } catch (TransportException $exception) {
            self::assertInstanceOf($expected, $exception);
        }
    }
}
