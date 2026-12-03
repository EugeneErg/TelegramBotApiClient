<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\RichText;

/**
 * A paragraph of text.
 */
final readonly class Paragraph implements RichBlock
{
    public function __construct(public RichText $text) {}
}
