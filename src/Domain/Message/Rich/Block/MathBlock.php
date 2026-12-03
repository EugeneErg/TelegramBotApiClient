<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

/**
 * A displayed mathematical expression.
 */
final readonly class MathBlock implements RichBlock
{
    public function __construct(public string $latex) {}
}
