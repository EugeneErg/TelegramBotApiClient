<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Reaction;

use InvalidArgumentException;

/**
 * A standard emoji reaction, e.g. new EmojiReaction('👍'). Telegram accepts only emoji from its reaction list
 * and those allowed in the chat.
 */
final readonly class EmojiReaction implements Reaction
{
    public function __construct(public string $emoji)
    {
        if ($emoji === '') {
            throw new InvalidArgumentException('Reaction emoji must not be empty.');
        }
    }

    public function equals(Reaction $other): bool
    {
        return $other instanceof self && $other->emoji === $this->emoji;
    }
}
