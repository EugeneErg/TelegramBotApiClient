<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Gift;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;

/**
 * The color scheme a unique gift lets its owner use for the name, replies and link previews; colors as 0xRRGGBB.
 */
final readonly class UniqueGiftColors
{
    /**
     * @param list<int> $lightOther 1-3 additional colors for light themes
     * @param list<int> $darkOther 1-3 additional colors for dark themes
     */
    public function __construct(
        public CustomEmojiId $modelEmoji,
        public CustomEmojiId $symbolEmoji,
        public int $lightMain,
        public array $lightOther,
        public int $darkMain,
        public array $darkOther,
    ) {
        Elements::check($lightOther, 'Unique gift colors light other', 'int');
        Elements::check($darkOther, 'Unique gift colors dark other', 'int');
    }
}
