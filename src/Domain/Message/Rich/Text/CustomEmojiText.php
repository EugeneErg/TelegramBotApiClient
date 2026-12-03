<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;

use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;

final readonly class CustomEmojiText implements RichText
{
    /**
     * @param string $alternative the ordinary emoji shown where custom emoji are unavailable
     */
    public function __construct(public CustomEmojiId $emoji, public string $alternative) {}

    public function plainText(): string
    {
        return $this->alternative;
    }
}
