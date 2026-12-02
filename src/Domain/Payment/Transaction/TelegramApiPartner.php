<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction;

/**
 * Payment for paid broadcasting.
 */
final readonly class TelegramApiPartner implements TransactionPartner
{
    public function __construct(public int $requestCount) {}
}
