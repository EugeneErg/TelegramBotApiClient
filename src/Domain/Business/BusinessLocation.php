<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Business;

use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;

final readonly class BusinessLocation
{
    public function __construct(public string $address, public ?GeoPoint $point = null) {}
}
