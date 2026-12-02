<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Shared;

use InvalidArgumentException;

final readonly class GeoPoint
{
    public function __construct(
        public float $latitude,
        public float $longitude,
    ) {
        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            throw new InvalidArgumentException(sprintf('Invalid coordinates %F, %F.', $latitude, $longitude));
        }
    }
}
