<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;

/**
 * Direct messages of the channel were switched or their price changed.
 */
final readonly class DirectMessagePriceChanged implements ServiceEvent
{
    /**
     * @param ?Money $price in stars; null if messages are free or disabled
     */
    public function __construct(public bool $enabled, public ?Money $price = null) {}
}
