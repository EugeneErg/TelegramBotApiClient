<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Exception;

use RuntimeException;

/**
 * A downloaded file could not be written where it was asked to go.
 */
final class FileWriteException extends RuntimeException implements TelegramExceptionInterface
{
    public static function to(string $destination): self
    {
        return new self(sprintf('Unable to write file "%s".', $destination));
    }
}
