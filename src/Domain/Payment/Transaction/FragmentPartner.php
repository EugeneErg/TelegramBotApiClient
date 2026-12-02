<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;

/**
 * Withdrawal through Fragment.
 */
final readonly class FragmentPartner implements TransactionPartner
{
    /**
     * @param ?DateTimeImmutable $withdrawnAt and $transactionUrl are set for a succeeded withdrawal
     */
    public function __construct(
        public ?WithdrawalStatus $status = null,
        public ?DateTimeImmutable $withdrawnAt = null,
        public ?Url $transactionUrl = null,
    ) {}
}
