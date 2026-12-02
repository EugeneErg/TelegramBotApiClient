<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;

final readonly class Location implements MessageContent, Media
{
    /**
     * @param ?float $horizontalAccuracy radius of uncertainty in meters, 0-1500
     * @param ?Duration $livePeriod for live locations: how long the location can be updated
     * @param ?int $heading for live locations: direction of movement in degrees, 1-360
     * @param ?int $proximityAlertRadius for live locations: alert distance to another chat member in meters
     */
    public function __construct(
        public GeoPoint $point,
        public ?float $horizontalAccuracy = null,
        public ?Duration $livePeriod = null,
        public ?int $heading = null,
        public ?int $proximityAlertRadius = null,
    ) {}

    public function isLive(): bool
    {
        return $this->livePeriod !== null;
    }
}
