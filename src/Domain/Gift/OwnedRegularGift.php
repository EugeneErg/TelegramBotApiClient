<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Gift;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

final readonly class OwnedRegularGift implements OwnedGift
{
    /**
     * @param bool $private the sender and text are visible only to the receiver
     * @param bool $saved shown on the owner's profile
     * @param ?int $convertStars stars the owner would get by converting the gift
     * @param ?int $prepaidUpgradeStars stars already paid by the sender for the upgrade
     */
    public function __construct(
        public Gift $gift,
        public DateTimeImmutable $sentAt,
        public ?OwnedGiftId $id = null,
        public ?User $sender = null,
        public ?FormattedText $text = null,
        public bool $private = false,
        public bool $saved = false,
        public bool $canBeUpgraded = false,
        public bool $refunded = false,
        public ?int $convertStars = null,
        public ?int $prepaidUpgradeStars = null,
        public bool $upgradeSeparate = false,
        public ?int $uniqueNumber = null,
    ) {}

    public function id(): ?OwnedGiftId
    {
        return $this->id;
    }

    public function sender(): ?User
    {
        return $this->sender;
    }

    public function sentAt(): DateTimeImmutable
    {
        return $this->sentAt;
    }
}
