<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Story\Area;

final readonly class StoryArea
{
    public function __construct(
        public AreaPosition $position,
        public AreaKind $kind,
    ) {}
}
