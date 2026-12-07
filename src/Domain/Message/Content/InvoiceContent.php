<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;

/**
 * A message with an invoice for a payment.
 */
final readonly class InvoiceContent implements MessageContent
{
    /**
     * @param string $startParameter deep-linking parameter that can be used to generate this invoice
     */
    public function __construct(
        public string $title,
        public string $description,
        public string $startParameter,
        public Money $total,
    ) {}
}
