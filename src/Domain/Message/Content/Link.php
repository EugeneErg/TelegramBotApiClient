<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;

/**
 * An HTTP link attached to a poll option.
 */
final readonly class Link implements Media
{
    public function __construct(public Url $url) {}
}
