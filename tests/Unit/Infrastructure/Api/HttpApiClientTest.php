<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Domain\Method\SendMessage;
use EugeneErg\TelegramBotApiClient\Domain\Type\Message;
use EugeneErg\TelegramBotApiClient\Domain\ValueObject\BotToken;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\ApiEndpoint;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\HttpApiClient;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\RequestFactory;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\ResponseDecoder;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\TransportException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Hydrator;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Schema;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeHttpTransport;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use PHPUnit\Framework\TestCase;

final class HttpApiClientTest extends TestCase
{
    private FakeHttpTransport $transport;

    private HttpApiClient $client;

    protected function setUp(): void
    {
        $token = BotToken::fromString(Fixtures::TOKEN);
        $schema = Schema::bundled();
        $this->transport = new FakeHttpTransport();
        $this->client = new HttpApiClient(
            new RequestFactory(new ApiEndpoint($token), new Normalizer($schema)),
            $this->transport,
            new ResponseDecoder($schema, new Hydrator($schema)),
            $token,
        );
    }

    public function testCallsMethod(): void
    {
        $this->transport->willReturnJson(['ok' => true, 'result' => Fixtures::message(10, ['text' => 'Hi'])]);

        $message = $this->client->call(new SendMessage(text: 'Hi', chatId: 42));

        self::assertInstanceOf(Message::class, $message);
        self::assertSame(10, $message->messageId);
        self::assertStringEndsWith('/sendMessage', $this->transport->lastRequest()->url);
    }

    public function testRedactsTokenInTransportErrors(): void
    {
        $this->transport->willReturn(new TransportException('Timeout for https://api.telegram.org/bot' . Fixtures::TOKEN . '/getMe', 28));

        try {
            $this->client->call(new SendMessage(text: 'Hi', chatId: 42));
            self::fail('Exception expected');
        } catch (TransportException $exception) {
            self::assertStringNotContainsString(Fixtures::TOKEN, $exception->getMessage());
            self::assertStringContainsString('bot123456:***', $exception->getMessage());
            self::assertSame(28, $exception->getCode());
            self::assertNull($exception->getPrevious());
        }
    }
}
