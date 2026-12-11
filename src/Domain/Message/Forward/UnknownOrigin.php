<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Forward;

use DateTimeImmutable;

/**
 * An origin kind unknown to this library version, kept with its raw data.
 */
final readonly class UnknownOrigin extends ForwardOrigin
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(DateTimeImmutable $sentAt, public string $type, public array $data)
    {
        parent::__construct($sentAt);
    }
}
