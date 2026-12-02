<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat;

use InvalidArgumentException;

/**
 * Public username of a channel, supergroup or bot, e.g. "@telegram".
 */
final readonly class ChatUsername implements ChatReference
{
    private const PATTERN = '/^[A-Za-z][A-Za-z0-9_]{3,31}$/D';

    /** Username without the leading "@". */
    public string $value;

    public function __construct(string $username)
    {
        $username = str_starts_with($username, '@') ? substr($username, 1) : $username;

        if (preg_match(self::PATTERN, $username) !== 1) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid Telegram username.', $username));
        }

        $this->value = $username;
    }

    public function withAt(): string
    {
        return '@' . $this->value;
    }

    public function equals(self $other): bool
    {
        return strcasecmp($this->value, $other->value) === 0;
    }
}
