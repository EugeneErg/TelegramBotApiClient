<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Exception;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use RuntimeException;

final class FileDownloadException extends RuntimeException implements TelegramExceptionInterface
{
    public static function notAvailable(string $fileId): self
    {
        return new self(sprintf('File "%s" is not available for download.', $fileId));
    }

    public static function unableToWrite(string $destination): self
    {
        return new self(sprintf('Unable to write file "%s".', $destination));
    }
}
