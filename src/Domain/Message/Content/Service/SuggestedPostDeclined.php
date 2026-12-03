<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Message\Message;

/**
 * A suggested post was declined. $post is the suggested post, when Telegram includes it.
 */
final readonly class SuggestedPostDeclined implements ServiceEvent
{
    public function __construct(public ?Message $post, public ?string $comment = null) {}
}
