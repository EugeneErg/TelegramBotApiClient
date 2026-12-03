<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Message\SuggestedPost\SuggestedPostRefundReason;

/**
 * Payment for a suggested post was refunded. $post is the suggested post, when Telegram includes it.
 */
final readonly class SuggestedPostRefunded implements ServiceEvent
{
    public function __construct(public ?Message $post, public SuggestedPostRefundReason $reason) {}
}
