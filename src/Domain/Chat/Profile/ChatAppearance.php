<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Profile;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Gift\UniqueGiftColors;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;

/**
 * How the chat looks: accent colors (Telegram's palette ids), background emoji and emoji status.
 */
final readonly class ChatAppearance
{
    /**
     * @param ?UniqueGiftColors $uniqueGiftColors a color scheme from a unique gift that replaces the accent colors
     */
    public function __construct(
        public int $accentColorId,
        public ?int $profileAccentColorId = null,
        public ?CustomEmojiId $backgroundEmoji = null,
        public ?CustomEmojiId $profileBackgroundEmoji = null,
        public ?CustomEmojiId $emojiStatus = null,
        public ?DateTimeImmutable $emojiStatusUntil = null,
        public ?UniqueGiftColors $uniqueGiftColors = null,
    ) {}
}
