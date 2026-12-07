<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Double;

use Fiber;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * A PSR-18 client the way fiber-based clients behave: it suspends the calling fiber until the answer is there.
 */
final class SuspendingClient implements ClientInterface
{
    /** @var list<string> */
    public array $inFlight = [];

    public function __construct(private readonly ClientInterface $inner) {}

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->inFlight[] = basename($request->getUri()->getPath());
        Fiber::suspend();

        return $this->inner->sendRequest($request);
    }
}
