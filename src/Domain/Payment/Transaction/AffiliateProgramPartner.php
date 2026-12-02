<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * Commission from an affiliate program.
 */
final readonly class AffiliateProgramPartner implements TransactionPartner
{
    /**
     * @param int $commissionPerMille share of the revenue the bot receives, per thousand
     */
    public function __construct(
        public int $commissionPerMille,
        public ?User $sponsor = null,
    ) {}
}
