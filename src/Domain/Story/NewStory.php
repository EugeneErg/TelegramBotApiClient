<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Story;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\Story\Area\StoryArea;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use InvalidArgumentException;

/**
 * A story to post or to put in place of an existing one.
 */
final readonly class NewStory
{
    public ?MessageText $caption;

    /** @var list<StoryArea> */
    public array $areas;

    /**
     * @param MessageText|string|null $caption 0-2048 characters
     * @param list<StoryArea> $areas clickable areas
     */
    public function __construct(
        public StoryMedia $media,
        MessageText|string|null $caption = null,
        array $areas = [],
    ) {
        $this->caption = $caption === null ? null : MessageText::of($caption);

        if ($this->caption !== null && mb_strlen($this->caption->text) > 2048) {
            throw new InvalidArgumentException('Story caption must be at most 2048 characters.');
        }

        Elements::check($areas, 'Story areas', StoryArea::class);
        $this->areas = array_values($areas);
    }
}
