<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Text\Entity;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;

/**
 * Clickable text that opens a URL.
 */
final readonly class TextLink extends MessageEntity
{
    public function __construct(int $offset, int $length, public Url $url)
    {
        parent::__construct($offset, $length);
    }
}
