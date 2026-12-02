<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use InvalidArgumentException;

/**
 * Seamless authorization on a website, a replacement for the Telegram Login Widget.
 */
final readonly class LoginUrl
{
    public Url $url;

    /**
     * @param Url $url HTTPS URL that receives the user authorization data
     * @param ?string $forwardText new text of the button in forwarded messages
     * @param ?ChatUsername $botUsername bot used for authorization, the current bot by default
     * @param bool $requestWriteAccess ask the user to allow the bot to send them messages
     */
    public function __construct(
        Url|string $url,
        public ?string $forwardText = null,
        public ?ChatUsername $botUsername = null,
        public bool $requestWriteAccess = false,
    ) {
        $this->url = is_string($url) ? new Url($url) : $url;

        if (!$this->url->isHttps()) {
            throw new InvalidArgumentException('Login URL must use HTTPS.');
        }
    }
}
