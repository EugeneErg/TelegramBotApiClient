<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\ShareTheme;

use EugeneErg\TelegramBotApiClient\Domain\Gift\BackdropColors;

/**
 * A background available for the theme of the screen for sharing a link to a user or a chat.
 */
final readonly class ShareThemeBackdrop
{
    public function __construct(public int $id, public string $name, public BackdropColors $colors) {}
}
