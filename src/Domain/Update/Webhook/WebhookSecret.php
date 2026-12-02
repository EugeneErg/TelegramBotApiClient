<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update\Webhook;

use InvalidArgumentException;

/**
 * Secret that Telegram sends in the X-Telegram-Bot-Api-Secret-Token header of every webhook request.
 */
final readonly class WebhookSecret
{
    public function __construct(public string $value)
    {
        if (preg_match('/^[A-Za-z0-9_-]{1,256}$/D', $value) !== 1) {
            throw new InvalidArgumentException('Webhook secret must be 1-256 characters: A-Z, a-z, 0-9, _ and -.');
        }
    }

    public static function generate(): self
    {
        return new self(bin2hex(random_bytes(32)));
    }

    public function matches(?string $header): bool
    {
        return $header !== null && hash_equals($this->value, $header);
    }
}
