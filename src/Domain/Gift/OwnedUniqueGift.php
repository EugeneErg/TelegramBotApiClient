<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Gift;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

final readonly class OwnedUniqueGift implements OwnedGift
{
    /**
     * @param ?int $transferStars stars needed to transfer the gift; null if the bot cannot transfer it
     * @param ?DateTimeImmutable $nextTransferAt when the gift can be transferred again
     */
    public function __construct(
        public UniqueGift $gift,
        public DateTimeImmutable $sentAt,
        public ?OwnedGiftId $id = null,
        public ?User $sender = null,
        public bool $saved = false,
        public bool $canBeTransferred = false,
        public ?int $transferStars = null,
        public ?DateTimeImmutable $nextTransferAt = null,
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
