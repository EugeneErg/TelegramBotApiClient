<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Exception;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;

/**
 * Flood control exceeded; the request may be repeated after {@see getRetryAfter()}.
 */
final class TooManyRequestsException extends ApiException implements RetryableExceptionInterface
{
    /**
     * How long to wait before repeating, at least a second: `->seconds`, or `->toInterval()` for a queue or a sleeper.
     */
    public function getRetryAfter(): Duration
    {
        return Duration::seconds(max(1, $this->retryAfterSeconds() ?? 1));
    }
}
