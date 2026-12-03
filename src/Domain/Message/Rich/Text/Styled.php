<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;

/**
 * Bold, italic, code and other styles; styles nest: Styled(Bold, Styled(Italic, …)).
 */
final readonly class Styled implements RichText
{
    public function __construct(public TextStyle $style, public RichText $text) {}

    public function plainText(): string
    {
        return $this->text->plainText();
    }
}
