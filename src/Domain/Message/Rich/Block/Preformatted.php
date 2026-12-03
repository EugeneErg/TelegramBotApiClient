<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\RichText;

/**
 * Preformatted text, e.g. code.
 */
final readonly class Preformatted implements RichBlock
{
    public function __construct(public RichText $text, public ?string $language = null) {}
}
