<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Double;

use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\TransportException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\HttpRequest;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\HttpResponse;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\HttpTransportInterface;
use LogicException;

final class FakeHttpTransport implements HttpTransportInterface
{
    /** @var list<HttpRequest> */
    public array $requests = [];

    /** @var list<HttpResponse|TransportException> */
    private array $queue = [];

    public function willReturn(HttpResponse|TransportException ...$responses): self
    {
        $this->queue = [...$this->queue, ...array_values($responses)];

        return $this;
    }

    /**
     * @param array<string, mixed> $envelope
     */
    public function willReturnJson(array $envelope, int $statusCode = 200): self
    {
        return $this->willReturn(new HttpResponse($statusCode, json_encode($envelope, JSON_THROW_ON_ERROR)));
    }

    public function send(HttpRequest $request): HttpResponse
    {
        $this->requests[] = $request;
        $response = array_shift($this->queue) ?? throw new LogicException('No more responses queued.');

        if ($response instanceof TransportException) {
            throw $response;
        }

        return $response;
    }

    public function lastRequest(): HttpRequest
    {
        return $this->requests[array_key_last($this->requests) ?? throw new LogicException('No requests sent.')];
    }
}
