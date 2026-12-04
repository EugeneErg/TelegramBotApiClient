<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Exception;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use RuntimeException;

/**
 * Mini App launch data must not be trusted: it is malformed, not signed by Telegram or too old.
 */
final class InvalidInitDataException extends RuntimeException implements TelegramExceptionInterface
{
    public static function malformed(string $reason): self
    {
        return new self('Malformed Mini App init data: ' . $reason);
    }

    public static function signatureMismatch(): self
    {
        return new self('Mini App init data is not signed by Telegram for this bot.');
    }

    public static function expired(int $ageSeconds, int $maxAgeSeconds): self
    {
        return new self(sprintf('Mini App init data is %d seconds old, more than the %d seconds allowed.', $ageSeconds, $maxAgeSeconds));
    }
}
