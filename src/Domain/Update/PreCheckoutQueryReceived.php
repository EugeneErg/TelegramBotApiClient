<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Payment\PreCheckoutQuery;

/**
 * The user is about to pay; answer within 10 seconds with Bot::approveCheckout() or declineCheckout().
 */
final readonly class PreCheckoutQueryReceived implements UpdateEvent
{
    public function __construct(public PreCheckoutQuery $query) {}
}
