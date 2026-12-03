<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Profile\Community;

/**
 * The chat joined a community.
 */
final readonly class CommunityChatJoined implements ServiceEvent
{
    public function __construct(public Community $community) {}
}
