<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Gift;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

/**
 * A page of owned gifts; pass $nextOffset to GiftQuery::after() for the next one.
 */
final readonly class OwnedGifts
{
    /**
     * @param int $total number of gifts in all pages
     * @param list<OwnedGift> $gifts
     */
    public function __construct(
        public int $total,
        public array $gifts,
        public ?string $nextOffset = null,
    ) {
        Elements::check($gifts, 'Owned gifts gifts', OwnedGift::class);
    }
}
