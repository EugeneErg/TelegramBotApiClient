<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;

/**
 * The price of messages from regular members of the supergroup changed.
 */
final readonly class PaidMessagePriceChanged implements ServiceEvent
{
    /**
     * @param Money $price in stars
     */
    public function __construct(public Money $price) {}
}
