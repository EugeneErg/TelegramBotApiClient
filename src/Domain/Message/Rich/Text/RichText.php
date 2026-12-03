<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;

/**
 * Formatted text of a rich message: a plain string, a sequence of parts, or a styled,
 * linked or special fragment wrapping other rich text.
 */
interface RichText
{
    /**
     * The text as a user reads it, without formatting.
     */
    public function plainText(): string;
}
