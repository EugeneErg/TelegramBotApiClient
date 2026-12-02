<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A user in the chat came close to another user sharing a live location.
 */
final readonly class ProximityAlertTriggered implements ServiceEvent
{
    /**
     * @param int $distance in meters
     */
    public function __construct(
        public User $traveler,
        public User $watcher,
        public int $distance,
    ) {}
}
