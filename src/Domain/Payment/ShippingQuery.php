<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * The user entered a shipping address for an invoice with a flexible price; answer with shipping options.
 */
final readonly class ShippingQuery
{
    public function __construct(
        public ShippingQueryId $id,
        public User $from,
        public InvoicePayload $payload,
        public ShippingAddress $address,
    ) {}
}
