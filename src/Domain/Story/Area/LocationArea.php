<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Story\Area;

use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;

final readonly class LocationArea implements AreaKind
{
    /**
     * @param ?string $countryCode ISO 3166-1 alpha-2; required for an address
     */
    public function __construct(
        public GeoPoint $point,
        public ?string $countryCode = null,
        public ?string $state = null,
        public ?string $city = null,
        public ?string $street = null,
    ) {}
}
