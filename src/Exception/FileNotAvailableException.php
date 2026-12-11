<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Exception;

use RuntimeException;

/**
 * Telegram gave no path to download the file from, for example because it is larger than 20 MB.
 */
final class FileNotAvailableException extends RuntimeException implements TelegramExceptionInterface
{
    public static function forFile(string $fileId): self
    {
        return new self(sprintf('File "%s" is not available for download.', $fileId));
    }
}
