<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Story\Area;

final readonly class UniqueGiftArea implements AreaKind
{
    public function __construct(public string $giftName) {}
}
