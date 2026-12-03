<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;

/**
 * An invisible named position that AnchorLink fragments lead to.
 */
final readonly class Anchor implements RichText
{
    public function __construct(public string $name) {}

    public function plainText(): string
    {
        return '';
    }
}
