<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Reaction;

use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;

final readonly class CustomEmojiReaction implements Reaction
{
    public function __construct(public CustomEmojiId $emoji) {}

    public function equals(Reaction $other): bool
    {
        return $other instanceof self && $other->emoji->equals($this->emoji);
    }
}
