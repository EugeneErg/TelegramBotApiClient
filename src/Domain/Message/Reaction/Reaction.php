<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Reaction;

/**
 * A reaction to a message: {@see EmojiReaction}, {@see CustomEmojiReaction} or {@see PaidReaction}.
 *
 * @phpstan-sealed CustomEmojiReaction|EmojiReaction|PaidReaction
 */
interface Reaction
{
    public function equals(self $other): bool;
}
