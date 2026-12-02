<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineMessageContent;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use InvalidArgumentException;

final readonly class LocationMessage implements InlineMessageContent, OutgoingContent, PollMedia, PollChoiceMedia
{
    /** Live location that can be edited indefinitely. */
    public const LIVE_FOREVER = 0x7FFFFFFF;

    /**
     * @param ?float $horizontalAccuracy radius of uncertainty in meters, 0-1500
     * @param ?Duration $livePeriod live location period: 60 seconds - 24 hours, or {@see LIVE_FOREVER} seconds
     * @param ?int $heading direction of movement for live locations, 1-360 degrees
     * @param ?int $proximityAlertRadius alert distance for live locations, 1-100000 meters
     */
    public function __construct(
        public GeoPoint $point,
        public ?float $horizontalAccuracy = null,
        public ?Duration $livePeriod = null,
        public ?int $heading = null,
        public ?int $proximityAlertRadius = null,
    ) {
        if ($horizontalAccuracy !== null && ($horizontalAccuracy < 0 || $horizontalAccuracy > 1500)) {
            throw new InvalidArgumentException('Horizontal accuracy must be 0-1500 meters.');
        }

        if ($livePeriod !== null && $livePeriod->seconds !== self::LIVE_FOREVER
            && ($livePeriod->seconds < 60 || $livePeriod->seconds > 86400)) {
            throw new InvalidArgumentException('Live period must be between 60 seconds and 24 hours.');
        }

        if (($heading !== null || $proximityAlertRadius !== null) && $livePeriod === null) {
            throw new InvalidArgumentException('Heading and proximity alerts are available for live locations only.');
        }

        if ($heading !== null && ($heading < 1 || $heading > 360)) {
            throw new InvalidArgumentException('Heading must be 1-360 degrees.');
        }

        if ($proximityAlertRadius !== null && ($proximityAlertRadius < 1 || $proximityAlertRadius > 100000)) {
            throw new InvalidArgumentException('Proximity alert radius must be 1-100000 meters.');
        }
    }
}
