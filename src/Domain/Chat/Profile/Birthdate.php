<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Profile;

/**
 * A user's date of birth; the year may be hidden.
 */
final readonly class Birthdate
{
    public function __construct(public int $day, public int $month, public ?int $year = null) {}
}
