<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Exception;

/**
 * Flood control exceeded (HTTP 429); the request may be repeated after {@see getRetryAfter()} seconds.
 */
final class TooManyRequestsException extends ApiException
{
    public function getRetryAfter(): int
    {
        return $this->getParameters()->retryAfter ?? 1;
    }
}
