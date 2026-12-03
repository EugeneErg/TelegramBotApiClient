<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Gift;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerFile;

/**
 * A regular gift that can be sent for Telegram Stars.
 */
final readonly class Gift
{
    /**
     * @param int $stars price
     * @param ?int $upgradeStars price of the upgrade to a unique gift, if it can be upgraded
     * @param bool $premiumOnly can be sent only by Telegram Premium users
     * @param ?GiftLimit $limit for limited gifts: in total
     * @param ?GiftLimit $personalLimit for limited gifts: by the bot
     * @param ?Chat $publisher the chat that published the gift
     * @param bool $canCustomizeAppearance once upgraded, the gift can customize the owner's appearance
     * @param ?int $uniqueVariants how many different unique gifts an upgrade can produce
     */
    public function __construct(
        public GiftId $id,
        public StickerFile $sticker,
        public int $stars,
        public ?int $upgradeStars = null,
        public bool $premiumOnly = false,
        public ?GiftLimit $limit = null,
        public ?GiftLimit $personalLimit = null,
        public ?Chat $publisher = null,
        public bool $canCustomizeAppearance = false,
        public ?GiftBackground $background = null,
        public ?int $uniqueVariants = null,
    ) {}
}
