<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Background\Background;

/**
 * The chat background was set.
 */
final readonly class ChatBackgroundSet implements ServiceEvent
{
    public function __construct(public Background $background) {}
}
