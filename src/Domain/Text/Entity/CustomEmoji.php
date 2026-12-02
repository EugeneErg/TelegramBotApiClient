<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Text\Entity;

use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;

final readonly class CustomEmoji extends MessageEntity
{
    public function __construct(int $offset, int $length, public CustomEmojiId $emojiId)
    {
        parent::__construct($offset, $length);
    }
}
