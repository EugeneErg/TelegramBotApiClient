<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;

/**
 * A link to an Anchor in the same message; an empty name leads to the top.
 */
final readonly class AnchorLink implements RichText
{
    public function __construct(public RichText $text, public string $anchor) {}

    public function plainText(): string
    {
        return $this->text->plainText();
    }
}
