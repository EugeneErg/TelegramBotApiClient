<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\RichText;

/**
 * A footer.
 */
final readonly class Footer implements RichBlock
{
    public function __construct(public RichText $text) {}
}
