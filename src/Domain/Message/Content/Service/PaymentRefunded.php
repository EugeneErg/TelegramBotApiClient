<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Payment\RefundedPayment;

/**
 * A payment was refunded.
 */
final readonly class PaymentRefunded implements ServiceEvent
{
    public function __construct(public RefundedPayment $payment) {}
}
