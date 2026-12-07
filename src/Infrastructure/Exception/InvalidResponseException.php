<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Exception;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use RuntimeException;
use Throwable;

/**
 * The response is not a valid Bot API response envelope.
 */
final class InvalidResponseException extends RuntimeException implements TelegramExceptionInterface
{
    public static function create(string $method, int $statusCode, string $body, ?Throwable $previous = null): self
    {
        $snippet = strlen($body) > 200 ? substr($body, 0, 200) . '...' : $body;

        return new self(sprintf('Invalid response to "%s" (HTTP %d): %s', $method, $statusCode, $snippet), previous: $previous);
    }
}
