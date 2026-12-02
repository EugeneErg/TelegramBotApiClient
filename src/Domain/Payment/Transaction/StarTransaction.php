<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarBalance;

/**
 * A Telegram Stars transaction of the bot: incoming has a source, outgoing has a receiver.
 */
final readonly class StarTransaction
{
    /**
     * @param string $id for successful payments, equals the Telegram payment charge id
     */
    public function __construct(
        public string $id,
        public StarBalance $amount,
        public DateTimeImmutable $at,
        public ?TransactionPartner $source = null,
        public ?TransactionPartner $receiver = null,
    ) {}

    public function isIncoming(): bool
    {
        return $this->source !== null;
    }
}
