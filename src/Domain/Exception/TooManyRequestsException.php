<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Exception;

use DateInterval;

/**
 * Flood control exceeded; the request may be repeated after {@see getRetryAfter()}.
 */
final class TooManyRequestsException extends ApiException implements RetryableExceptionInterface
{
    public function getRetryAfter(): DateInterval
    {
        return new DateInterval('PT' . max(1, $this->retryAfterSeconds() ?? 1) . 'S');
    }

    public function getRetryAfterSeconds(): int
    {
        return max(1, $this->retryAfterSeconds() ?? 1);
    }
}
