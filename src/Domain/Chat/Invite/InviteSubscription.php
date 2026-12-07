<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Invite;

use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;

/**
 * Paid membership: the price in Telegram Stars is charged once per period.
 */
final readonly class InviteSubscription
{
    public function __construct(
        public Duration $period,
        public Money $price,
    ) {}
}
