<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Text\Entity;

use DateTimeImmutable;

/**
 * Date and time shown in the reader's time zone and locale.
 */
final readonly class FormattedDateTime extends MessageEntity
{
    /**
     * @param ?string $format Telegram date-time format string, see the "Date-time entity formatting" section of the Bot API
     */
    public function __construct(int $offset, int $length, public DateTimeImmutable $dateTime, public ?string $format = null)
    {
        parent::__construct($offset, $length);
    }
}
