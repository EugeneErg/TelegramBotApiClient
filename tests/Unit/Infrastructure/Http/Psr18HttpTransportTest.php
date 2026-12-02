<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Http;

use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\TransportException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\HttpRequest;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\Psr18HttpTransport;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

final class Psr18HttpTransportTest extends TestCase
{
    public function testSendsRequestAndConvertsResponse(): void
    {
        $client = new class implements ClientInterface {
            public ?RequestInterface $request = null;

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->request = $request;

                return new Response(400, ['Content-Type' => 'application/json'], '{"ok":false}');
            }
        };
        $factory = new Psr17Factory();

        $response = (new Psr18HttpTransport($client, $factory, $factory))->send(
            new HttpRequest('POST', 'https://api.telegram.org/bot1:x/getMe', ['Content-Type' => 'application/json'], '{}'),
        );

        self::assertSame(400, $response->statusCode);
        self::assertSame('{"ok":false}', $response->body);
        self::assertSame('application/json', $response->headers['content-type']);
        self::assertNotNull($client->request);
        self::assertSame('POST', $client->request->getMethod());
        self::assertSame('{}', (string) $client->request->getBody());
        self::assertSame('application/json', $client->request->getHeaderLine('Content-Type'));
    }

    public function testWrapsClientExceptions(): void
    {
        $client = new class implements ClientInterface {
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                throw new class ('Connection refused') extends RuntimeException implements ClientExceptionInterface {};
            }
        };
        $factory = new Psr17Factory();

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('Connection refused');

        (new Psr18HttpTransport($client, $factory, $factory))->send(new HttpRequest('GET', 'https://example.com'));
    }
}
