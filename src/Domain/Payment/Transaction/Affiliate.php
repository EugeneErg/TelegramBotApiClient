<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarBalance;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * The affiliate that received a commission from a transaction.
 */
final readonly class Affiliate
{
    /**
     * @param User|Chat|null $receiver the bot, user or chat that got the commission, if Telegram tells
     * @param int $commissionPerMille Stars per 1000 Stars the bot received from referred users
     * @param StarBalance $amount the commission from this transaction; negative for refunds
     */
    public function __construct(
        public User|Chat|null $receiver,
        public int $commissionPerMille,
        public StarBalance $amount,
    ) {}
}
