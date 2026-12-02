<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use EugeneErg\TelegramBotApiClient\Domain\Shared\StringIdentifier;

/**
 * Telegram identifier of a payment; needed to refund a payment in Telegram Stars.
 */
final readonly class TelegramPaymentChargeId extends StringIdentifier {}
