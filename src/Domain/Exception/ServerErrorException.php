<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Exception;

/**
 * Telegram server error (HTTP 5xx), the request may be retried.
 */
final class ServerErrorException extends ApiException implements RetryableExceptionInterface {}
