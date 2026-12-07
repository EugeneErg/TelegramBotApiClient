<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\ShareTheme;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;

final readonly class EmojiShareTheme implements ShareTheme
{
    /**
     * @param list<string|CustomEmojiId> $emojis ordinary emoji as strings, custom ones by id
     * @param ?int $backdropId one of Bot::shareThemeBackdrops()
     */
    public function __construct(public array $emojis, public ?int $backdropId = null)
    {
        Elements::check($emojis, 'Emoji share theme emojis', 'string', CustomEmojiId::class);
    }
}
