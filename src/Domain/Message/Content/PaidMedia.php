<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;

/**
 * Media available for Telegram Stars.
 */
final readonly class PaidMedia implements MessageContent
{
    /**
     * @param int $stars price of access
     * @param non-empty-list<PaidMediaItem> $items
     */
    public function __construct(
        public int $stars,
        public array $items,
        public ?FormattedText $caption = null,
        public bool $captionAboveMedia = false,
    ) {
        Elements::check($items, 'Paid media items', PaidMediaItem::class);
    }

    public function isPurchased(): bool
    {
        return !$this->items[0] instanceof PaidMediaPreview;
    }
}
