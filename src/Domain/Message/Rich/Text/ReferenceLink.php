<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;

/**
 * A link to a Reference (footnote) in the same message.
 */
final readonly class ReferenceLink implements RichText
{
    public function __construct(public RichText $text, public string $reference) {}

    public function plainText(): string
    {
        return $this->text->plainText();
    }
}
