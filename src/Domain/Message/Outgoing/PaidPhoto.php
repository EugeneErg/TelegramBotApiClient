<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\File\FileSource;

final readonly class PaidPhoto implements PaidMediaFile
{
    public function __construct(public FileSource $photo) {}
}
