<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use DateTimeImmutable;

/**
 * The payment is a recurring payment for a subscription.
 */
final readonly class Subscription
{
    /**
     * @param bool $isFirstPayment the subscription has just started
     */
    public function __construct(
        public DateTimeImmutable $expiresAt,
        public bool $isFirstPayment,
    ) {}
}
