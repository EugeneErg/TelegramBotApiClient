<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Story;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;

final readonly class Story
{
    public function __construct(
        public Chat $chat,
        public StoryId $id,
    ) {}
}
