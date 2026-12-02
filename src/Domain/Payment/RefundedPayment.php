<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use Money\Money;

final readonly class RefundedPayment
{
    public function __construct(
        public Money $total,
        public InvoicePayload $payload,
        public TelegramPaymentChargeId $telegramChargeId,
        public ?ProviderPaymentChargeId $providerChargeId = null,
    ) {}
}
