<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Exception;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use RuntimeException;

/**
 * The HTTP request could not be performed (network error, timeout, unexpected HTTP status).
 */
final class TransportException extends RuntimeException implements TelegramExceptionInterface {}
