<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message;

use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;

/**
 * The part of the replied message that is quoted.
 */
final readonly class Quote
{
    /**
     * @param int $position position of the quote in the original message in UTF-16 code units
     * @param bool $manual the quote was chosen manually by the sender
     */
    public function __construct(
        public FormattedText $text,
        public int $position,
        public bool $manual = false,
    ) {}
}
