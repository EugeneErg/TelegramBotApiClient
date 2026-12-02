<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use Money\Money;

final readonly class SuccessfulPayment
{
    /**
     * @param ?ProviderPaymentChargeId $providerChargeId absent for payments in Telegram Stars
     * @param ?Subscription $subscription set for recurring payments
     */
    public function __construct(
        public Money $total,
        public InvoicePayload $payload,
        public TelegramPaymentChargeId $telegramChargeId,
        public ?ProviderPaymentChargeId $providerChargeId,
        public ?ShippingOptionId $shippingOptionId = null,
        public ?OrderInfo $orderInfo = null,
        public ?Subscription $subscription = null,
    ) {}

    public function isInStars(): bool
    {
        return Stars::isStars($this->total);
    }
}
