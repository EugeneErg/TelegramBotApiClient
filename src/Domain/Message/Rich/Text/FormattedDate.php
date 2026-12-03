<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;

use DateTimeImmutable;

/**
 * A date and time shown in the reader's time zone and locale.
 */
final readonly class FormattedDate implements RichText
{
    /**
     * @param string $format Telegram's date-time entity format
     */
    public function __construct(public RichText $text, public DateTimeImmutable $at, public string $format) {}

    public function plainText(): string
    {
        return $this->text->plainText();
    }
}
