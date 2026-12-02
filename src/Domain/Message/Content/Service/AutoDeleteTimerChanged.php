<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;

/**
 * The auto-delete timer of messages in the chat was changed.
 */
final readonly class AutoDeleteTimerChanged implements ServiceEvent
{
    /**
     * @param ?Duration $time null when auto-deletion was turned off
     */
    public function __construct(
        public ?Duration $time,
    ) {}
}
