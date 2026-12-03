<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;

use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichButton;

/**
 * A button inside the text.
 */
final readonly class ButtonText implements RichText
{
    public function __construct(public RichButton $button) {}

    public function plainText(): string
    {
        return $this->button->text->plainText();
    }
}
