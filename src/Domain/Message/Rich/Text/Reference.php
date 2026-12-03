<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;

/**
 * A footnote that ReferenceLink fragments point to.
 */
final readonly class Reference implements RichText
{
    public function __construct(public RichText $text, public string $name) {}

    public function plainText(): string
    {
        return $this->text->plainText();
    }
}
