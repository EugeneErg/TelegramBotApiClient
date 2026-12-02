<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Exception;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use RuntimeException;
use Throwable;

/**
 * Data received from Telegram cannot be represented in the domain model.
 */
final class MappingException extends RuntimeException implements TelegramExceptionInterface
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self($reason, 0, $previous);
    }
}
