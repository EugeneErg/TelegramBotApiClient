<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Gift;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;

/**
 * A unique (upgraded) gift; can be looked up by name with Gifts::unique().
 */
final readonly class UniqueGift
{
    /**
     * @param GiftId $giftId the regular gift it was upgraded from
     * @param string $name unique name, for links like t.me/nft/<name>
     * @param int $number among unique gifts of the same base
     */
    public function __construct(
        public GiftId $giftId,
        public string $baseName,
        public string $name,
        public int $number,
        public UniqueGiftPart $model,
        public UniqueGiftPart $symbol,
        public UniqueGiftPart $backdrop,
        public bool $premiumOnly = false,
        public bool $burned = false,
        public bool $fromBlockchain = false,
        public ?Chat $publisher = null,
        public ?UniqueGiftColors $colors = null,
    ) {}
}
