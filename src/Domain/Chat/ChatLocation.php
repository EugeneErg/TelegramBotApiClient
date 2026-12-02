<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat;

use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;

/**
 * Location a supergroup is connected to.
 */
final readonly class ChatLocation
{
    public function __construct(
        public GeoPoint $point,
        public string $address,
    ) {}
}
