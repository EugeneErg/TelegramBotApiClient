<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message;

use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\RichText;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;

/**
 * The part of the replied message that is quoted.
 */
final readonly class Quote
{
    /**
     * @param int $position position of the quote in the original message in UTF-16 code units
     * @param bool $manual the quote was chosen manually by the sender
     * @param ?RichText $rich the quote with its formatting when it was taken from a rich message; $text is then plain
     */
    public function __construct(
        public FormattedText $text,
        public int $position,
        public bool $manual = false,
        public ?RichText $rich = null,
    ) {}
}
