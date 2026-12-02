<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline;

use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ButtonStyle;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use InvalidArgumentException;

/**
 * Launches a Web App. Available only in private chats between a user and the bot.
 */
final readonly class WebAppButton extends InlineButton
{
    public Url $url;

    public function __construct(
        string $text,
        Url|string $url,
        ?CustomEmojiId $icon = null,
        ?ButtonStyle $style = null,
        bool $disabled = false,
    ) {
        $this->url = is_string($url) ? new Url($url) : $url;

        if (!$this->url->isHttps()) {
            throw new InvalidArgumentException('Web App URL must use HTTPS.');
        }

        parent::__construct($text, $icon, $style, $disabled);
    }
}
