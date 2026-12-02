<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Double;

use LogicException;
use Nyholm\Psr7\Response;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class FakeHttpClient implements ClientInterface
{
    /** @var list<RequestInterface> */
    public array $requests = [];

    /** @var list<ResponseInterface|ClientExceptionInterface> */
    private array $queue = [];

    public function willReturn(ResponseInterface|ClientExceptionInterface ...$responses): self
    {
        $this->queue = [...$this->queue, ...array_values($responses)];

        return $this;
    }

    /**
     * @param array<string, mixed> $envelope
     */
    public function willReturnJson(array $envelope, int $status = 200): self
    {
        return $this->willReturn(new Response($status, ['Content-Type' => 'application/json'], json_encode($envelope, JSON_THROW_ON_ERROR)));
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;
        $response = array_shift($this->queue) ?? throw new LogicException('No response queued.');

        if ($response instanceof ClientExceptionInterface) {
            throw $response;
        }

        return $response;
    }

    public function lastRequest(): RequestInterface
    {
        return $this->requests[array_key_last($this->requests) ?? throw new LogicException('No requests.')];
    }
}
