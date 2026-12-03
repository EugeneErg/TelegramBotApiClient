<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\RichText;
use InvalidArgumentException;

/**
 * A section heading; level 1 is the largest, 6 the smallest.
 */
final readonly class Heading implements RichBlock
{
    public function __construct(public RichText $text, public int $level = 1)
    {
        if ($level < 1 || $level > 6) {
            throw new InvalidArgumentException('Heading level must be 1-6.');
        }
    }
}
