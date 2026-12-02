<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use InvalidArgumentException;

/**
 * Button above the results: opens a Web App or the private chat with the bot (e.g. to log in first).
 */
final readonly class InlineResultsButton
{
    private function __construct(
        public string $text,
        public ?Url $webApp,
        public ?string $startParameter,
    ) {
        if ($text === '') {
            throw new InvalidArgumentException('Button text must not be empty.');
        }
    }

    /**
     * Opens a Web App; it can switch back to inline mode with Telegram.WebApp.switchInlineQuery().
     */
    public static function webApp(string $text, Url|string $url): self
    {
        $url = is_string($url) ? new Url($url) : $url;

        if (!$url->isHttps()) {
            throw new InvalidArgumentException('Web App URL must use HTTPS.');
        }

        return new self($text, $url, null);
    }

    /**
     * Opens the private chat with the bot and sends /start with the parameter.
     *
     * @param string $parameter 1-64 characters: A-Z, a-z, 0-9, _ and -
     */
    public static function start(string $text, string $parameter): self
    {
        if (preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $parameter) !== 1) {
            throw new InvalidArgumentException('Start parameter must be 1-64 characters: A-Z, a-z, 0-9, _ and -.');
        }

        return new self($text, null, $parameter);
    }
}
