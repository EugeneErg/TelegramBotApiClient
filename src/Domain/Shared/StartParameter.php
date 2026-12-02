<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Shared;

use InvalidArgumentException;

/**
 * Deep-linking parameter: the bot receives it as "/start <parameter>" when the user opens t.me/bot?start=<parameter>.
 */
final readonly class StartParameter
{
    public function __construct(public string $value)
    {
        if (preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $value) !== 1) {
            throw new InvalidArgumentException('Start parameter must be 1-64 characters: A-Z, a-z, 0-9, _ and -.');
        }
    }

    public static function of(self|string $parameter): self
    {
        return is_string($parameter) ? new self($parameter) : $parameter;
    }
}
