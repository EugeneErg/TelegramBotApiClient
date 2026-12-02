<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Bot;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use InvalidArgumentException;

/**
 * Launches a Web App.
 */
final readonly class WebAppMenuButton implements MenuButton
{
    public Url $url;

    public function __construct(
        public string $text,
        Url|string $url,
    ) {
        $this->url = is_string($url) ? new Url($url) : $url;

        if ($text === '') {
            throw new InvalidArgumentException('Menu button text must not be empty.');
        }

        if (!$this->url->isHttps()) {
            throw new InvalidArgumentException('Web App URL must use HTTPS.');
        }
    }
}
