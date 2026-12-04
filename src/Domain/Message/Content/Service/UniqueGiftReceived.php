<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Gift\OwnedGiftId;
use EugeneErg\TelegramBotApiClient\Domain\Gift\UniqueGift;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;

/**
 * A unique gift was sent or received.
 */
final readonly class UniqueGiftReceived implements ServiceEvent
{
    /**
     * @param string $origin how it was obtained: "upgrade", "transfer", "resale", "gifted_upgrade", "offer"...
     */
    public function __construct(
        public UniqueGift $gift,
        public string $origin,
        public ?OwnedGiftId $ownedId = null,
        public ?FormattedText $text = null,
        public bool $private = false,
        public ?int $transferStars = null,
        public ?DateTimeImmutable $nextTransferAt = null,
        public ?Money $lastResalePrice = null,
    ) {}
}
