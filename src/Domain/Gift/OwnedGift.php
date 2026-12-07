<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Gift;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A gift owned by a user, chat or business account: {@see OwnedRegularGift} or {@see OwnedUniqueGift}.
 *
 * @phpstan-sealed OwnedRegularGift|OwnedUniqueGift
 */
interface OwnedGift
{
    /**
     * Set only for gifts of business accounts the bot manages.
     */
    public function id(): ?OwnedGiftId;

    public function sender(): ?User;

    public function sentAt(): DateTimeImmutable;
}
