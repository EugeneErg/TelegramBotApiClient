<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Business\BusinessConnection;

/**
 * The bot was connected to or disconnected from a business account, or the connection changed.
 */
final readonly class BusinessConnectionChanged implements UpdateEvent
{
    public function __construct(public BusinessConnection $connection) {}
}
