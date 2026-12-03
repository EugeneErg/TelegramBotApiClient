<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Business;

use EugeneErg\TelegramBotApiClient\Domain\File\StickerFile;

final readonly class BusinessIntro
{
    public function __construct(public ?string $title = null, public ?string $message = null, public ?StickerFile $sticker = null) {}
}
