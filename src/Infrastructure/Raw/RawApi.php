<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Raw;

use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;

/**
 * Low-level access to every Bot API method with wire-level types (1:1 with the specification).
 *
 * Prefer the domain-level {@see \EugeneErg\TelegramBotApiClient\Application\Bot}; use this only
 * for methods that the domain model does not cover yet.
 */
final readonly class RawApi implements RawClientInterface
{
    use RawApiMethods;

    public function __construct(private RawClientInterface $client) {}

    public function call(MethodInterface $method): mixed
    {
        return $this->client->call($method);
    }
}
