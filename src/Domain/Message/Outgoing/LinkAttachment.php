<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use InvalidArgumentException;

/**
 * An HTTP link attached to a poll option.
 */
final readonly class LinkAttachment implements PollChoiceMedia
{
    public Url $url;

    public function __construct(Url|string $url)
    {
        $this->url = is_string($url) ? new Url($url) : $url;

        if (str_starts_with(strtolower($this->url->value), 'tg://')) {
            throw new InvalidArgumentException('Only HTTP links can be attached to poll options.');
        }
    }
}
