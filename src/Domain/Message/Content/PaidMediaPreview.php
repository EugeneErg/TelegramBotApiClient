<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;

/**
 * Paid media not yet bought: only its size and length are known.
 */
final readonly class PaidMediaPreview implements PaidMediaItem
{
    public function __construct(
        public ?int $width = null,
        public ?int $height = null,
        public ?Duration $duration = null,
    ) {}
}
