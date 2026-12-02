<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use EugeneErg\TelegramBotApiClient\Domain\User\User;
use Money\Money;

/**
 * The user confirmed the payment; answer within 10 seconds to approve or reject the checkout.
 */
final readonly class PreCheckoutQuery
{
    public function __construct(
        public PreCheckoutQueryId $id,
        public User $from,
        public Money $total,
        public InvoicePayload $payload,
        public ?ShippingOptionId $shippingOptionId = null,
        public ?OrderInfo $orderInfo = null,
    ) {}
}
