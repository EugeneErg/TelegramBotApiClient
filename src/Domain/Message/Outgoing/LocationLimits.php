<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use InvalidArgumentException;

/**
 * The limits Telegram puts on a location, shared by sending and updating one.
 *
 * @internal
 */
final class LocationLimits
{
    public static function check(?float $horizontalAccuracy, ?int $heading, ?int $proximityAlertRadius): void
    {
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
