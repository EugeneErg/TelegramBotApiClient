<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Forward;

use DateTimeImmutable;

/**
 * The original sender hides their account in forwarded messages; only the name is known.
 */
final readonly class HiddenUserOrigin extends ForwardOrigin
{
    public function __construct(DateTimeImmutable $sentAt, public string $senderName)
    {
        parent::__construct($sentAt);
    }
}
