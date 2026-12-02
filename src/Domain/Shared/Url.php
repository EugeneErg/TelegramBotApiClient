<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Shared;

use InvalidArgumentException;

/**
 * Absolute URL with a scheme accepted by Telegram (http, https or tg).
 */
final readonly class Url
{
    private const SCHEMES = ['http', 'https', 'tg'];

    public function __construct(public string $value)
    {
        $scheme = parse_url($value, PHP_URL_SCHEME);

        if (!is_string($scheme) || !in_array(strtolower($scheme), self::SCHEMES, true) || preg_match('/\s/', $value) === 1) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid http(s) or tg:// URL.', $value));
        }
    }

    public function isHttps(): bool
    {
        return str_starts_with(strtolower($this->value), 'https://');
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
