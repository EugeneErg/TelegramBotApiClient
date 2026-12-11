<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Forward;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

final readonly class UserOrigin extends ForwardOrigin
{
    public function __construct(DateTimeImmutable $sentAt, public User $user)
    {
        parent::__construct($sentAt);
    }
}
