<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline;

use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ButtonStyle;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;

/**
 * Opens an HTTP or tg:// URL. tg://user?id=<user_id> mentions a user by identifier.
 */
final readonly class UrlButton extends InlineButton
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

        parent::__construct($text, $icon, $style, $disabled);
    }
}
