<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Exception;

use EugeneErg\TelegramBotApiClient\Domain\Exception\RetryableExceptionInterface;
use RuntimeException;

/**
 * The HTTP request could not be performed (network error, timeout, unexpected HTTP status).
 */
final class TransportException extends RuntimeException implements RetryableExceptionInterface {}
