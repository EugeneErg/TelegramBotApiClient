<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Payment\ShippingQuery;

/**
 * The user entered a shipping address; answer with Bot::answerShippingQuery() or declineShippingQuery().
 */
final readonly class ShippingQueryReceived implements UpdateEvent
{
    public function __construct(public ShippingQuery $query) {}
}
