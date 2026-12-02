<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\Story\Story;

/**
 * A forwarded story.
 */
final readonly class ForwardedStory implements MessageContent
{
    public function __construct(public Story $story) {}
}
