<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Gift\Gift;
use EugeneErg\TelegramBotApiClient\Domain\Gift\OwnedGiftId;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;

/**
 * A regular gift was sent or received; with $upgradePurchased, the upgrade of an earlier gift was paid for.
 */
final readonly class GiftReceived implements ServiceEvent
{
    /**
     * @param ?OwnedGiftId $ownedId for gifts received on behalf of business accounts
     * @param bool $upgradePurchased the service message is about the upgrade bought after the gift was sent
     */
    public function __construct(
        public Gift $gift,
        public ?OwnedGiftId $ownedId = null,
        public ?FormattedText $text = null,
        public bool $private = false,
        public bool $canBeUpgraded = false,
        public ?int $convertStars = null,
        public ?int $prepaidUpgradeStars = null,
        public bool $upgradeSeparate = false,
        public ?int $uniqueNumber = null,
        public bool $upgradePurchased = false,
    ) {}
}
