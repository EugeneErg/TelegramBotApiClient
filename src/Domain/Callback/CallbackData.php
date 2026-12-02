<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Callback;

use InvalidArgumentException;

/**
 * Data attached to a callback button and sent back to the bot when it is pressed, 1-64 bytes.
 */
final readonly class CallbackData implements CallbackPayload
{
    public const MAX_BYTES = 64;

    public function __construct(public string $value)
    {
        if ($value === '' || strlen($value) > self::MAX_BYTES) {
            throw new InvalidArgumentException(sprintf('Callback data must be 1-%d bytes long.', self::MAX_BYTES));
        }
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
