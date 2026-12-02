<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use InvalidArgumentException;

/**
 * Photos and videos that users unlock for Telegram Stars. In channels, the stars go to the channel's balance.
 */
final readonly class PaidMediaMessage implements OutgoingContent
{
    /** @var non-empty-list<PaidMediaFile> */
    public array $items;

    public ?MessageText $caption;

    /**
     * @param int $stars price, 1-25000
     * @param non-empty-list<PaidMediaFile> $items 1-10 photos and videos
     * @param ?string $payload 0-128 bytes; not shown to users, reported in PaidMediaPurchased
     */
    public function __construct(
        public int $stars,
        array $items,
        MessageText|string|null $caption = null,
        public bool $captionAboveMedia = false,
        public ?string $payload = null,
    ) {
        if ($stars < 1 || $stars > 25000) {
            throw new InvalidArgumentException('Paid media costs 1-25000 Telegram Stars.');
        }

        Elements::check($items, 'Paid media', PaidMediaFile::class);

        if ($items === [] || count($items) > 10) {
            throw new InvalidArgumentException('Paid media has 1-10 items.');
        }

        if ($payload !== null && strlen($payload) > 128) {
            throw new InvalidArgumentException('Paid media payload must be at most 128 bytes.');
        }

        $this->items = array_values($items);
        $this->caption = $caption === null ? null : MessageText::of($caption);
    }
}
