<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline;

use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ButtonStyle;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;

/**
 * Authorizes the user on a website. Received messages show such buttons as {@see UrlButton}.
 */
final readonly class LoginButton extends InlineButton
{
    public function __construct(
        string $text,
        public LoginUrl $loginUrl,
        ?CustomEmojiId $icon = null,
        ?ButtonStyle $style = null,
        bool $disabled = false,
    ) {
        parent::__construct($text, $icon, $style, $disabled);
    }
}
