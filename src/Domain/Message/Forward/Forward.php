<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Forward;

final readonly class Forward
{
    /**
     * @param bool $automatic the message is a channel post automatically forwarded to the linked discussion group
     */
    public function __construct(
        public ForwardOrigin $origin,
        public bool $automatic = false,
    ) {}
}
