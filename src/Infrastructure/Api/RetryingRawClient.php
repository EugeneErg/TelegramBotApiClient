<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Api;

use DateInterval;
use EugeneErg\TelegramBotApiClient\Application\Port\Sleeper;
use EugeneErg\TelegramBotApiClient\Domain\Exception\RetryableExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TooManyRequestsException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Repeats requests that certainly were not executed (flood control, HTTP 429) and,
 * for read-only methods only, requests that failed with a server or network error.
 *
 * A sending method that timed out may have been executed by Telegram; repeating it
 * could deliver a message twice, so such failures are always rethrown.
 *
 * @internal
 */
final readonly class RetryingRawClient implements RawClientInterface
{
    private const SERVER_ERROR_DELAY = 'PT1S';

    /**
     * @param int<1, max> $maxAttempts
     */
    public function __construct(
        private RawClientInterface $inner,
        private Sleeper $sleeper,
        private int $maxAttempts = 3,
        private LoggerInterface $logger = new NullLogger(),
    ) {
        if ($maxAttempts < 1) {
            throw new InvalidArgumentException('At least one attempt is required.');
        }
    }

    public function call(MethodInterface $method): mixed
    {
        $attempt = 1;

        while (true) {
            try {
                return $this->inner->call($method);
            } catch (TooManyRequestsException $exception) {
                $delay = $exception->getRetryAfter()->toInterval();
            } catch (RetryableExceptionInterface $exception) {
                if (!self::isReadOnly($method::getName())) {
                    throw $exception;
                }

                $delay = new DateInterval(self::SERVER_ERROR_DELAY);
            }

            if ($attempt >= $this->maxAttempts) {
                throw $exception;
            }

            $this->logger->notice('Retrying Telegram method {method} after {error}', [
                'method' => $method::getName(),
                'attempt' => $attempt,
                'error' => $exception->getMessage(),
            ]);
            $this->sleeper->sleep($delay);
            ++$attempt;
        }
    }

    public static function isReadOnly(string $method): bool
    {
        return str_starts_with($method, 'get');
    }
}
