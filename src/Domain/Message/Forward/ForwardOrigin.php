<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Forward;

use DateTimeImmutable;

/**
 * Where a forwarded message originally came from.
 *
 * @phpstan-sealed ChannelOrigin|ChatOrigin|HiddenUserOrigin|UnknownOrigin|UserOrigin
 */
abstract readonly class ForwardOrigin
{
    public function __construct(public DateTimeImmutable $sentAt) {}
}
