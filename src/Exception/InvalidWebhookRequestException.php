<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Exception;

use RuntimeException;

final class InvalidWebhookRequestException extends RuntimeException implements TelegramExceptionInterface
{
    public static function secretTokenMismatch(): self
    {
        return new self('Webhook secret token is missing or does not match.');
    }
}
