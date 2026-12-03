<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

/**
 * The user logged in to a website through the bot.
 */
final readonly class WebsiteConnected implements ServiceEvent
{
    public function __construct(public string $domain) {}
}
