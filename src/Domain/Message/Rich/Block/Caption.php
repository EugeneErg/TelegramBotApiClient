<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\RichText;

/**
 * A caption of a media, gallery or map block, with an optional credit.
 */
final readonly class Caption
{
    public function __construct(public RichText $text, public ?RichText $credit = null) {}
}
