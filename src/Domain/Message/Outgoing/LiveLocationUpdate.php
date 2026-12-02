<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use InvalidArgumentException;

/**
 * New state of a live location sent by the bot.
 */
final readonly class LiveLocationUpdate
{
    /**
     * @param ?float $horizontalAccuracy radius of uncertainty in meters, 0-1500
     * @param ?int $heading direction of movement, 1-360 degrees
     * @param ?int $proximityAlertRadius alert distance, 1-100000 meters
     * @param ?Duration $livePeriod new period counted from the sending of the message; it must be longer than the current one,
     *                              or {@see LocationMessage::LIVE_FOREVER} seconds
     */
    public function __construct(
        public GeoPoint $point,
        public ?float $horizontalAccuracy = null,
        public ?int $heading = null,
        public ?int $proximityAlertRadius = null,
        public ?Duration $livePeriod = null,
    ) {
        if ($horizontalAccuracy !== null && ($horizontalAccuracy < 0 || $horizontalAccuracy > 1500)) {
            throw new InvalidArgumentException('Horizontal accuracy must be 0-1500 meters.');
        }

        if ($heading !== null && ($heading < 1 || $heading > 360)) {
            throw new InvalidArgumentException('Heading must be 1-360 degrees.');
        }

        if ($proximityAlertRadius !== null && ($proximityAlertRadius < 1 || $proximityAlertRadius > 100000)) {
            throw new InvalidArgumentException('Proximity alert radius must be 1-100000 meters.');
        }
    }
}
