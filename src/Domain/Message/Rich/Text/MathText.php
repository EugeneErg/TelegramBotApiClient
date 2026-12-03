<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;

/**
 * An inline mathematical expression.
 */
final readonly class MathText implements RichText
{
    public function __construct(public string $latex) {}

    public function plainText(): string
    {
        return $this->latex;
    }
}
