<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Payment\SuccessfulPayment;

/**
 * The user paid an invoice; deliver the goods.
 */
final readonly class PaymentSucceeded implements ServiceEvent
{
    public function __construct(public SuccessfulPayment $payment) {}
}
