<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\ShareTheme;

use EugeneErg\TelegramBotApiClient\Domain\Gift\UniqueGift;

final readonly class UniqueGiftShareTheme implements ShareTheme
{
    public function __construct(public UniqueGift $gift) {}
}
