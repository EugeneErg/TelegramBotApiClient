<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Text\Entity;

/**
 * An entity kind unknown to this library version, kept with its raw data.
 */
final readonly class UnknownEntity extends MessageEntity
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(int $offset, int $length, public string $type, public array $data)
    {
        parent::__construct($offset, $length);
    }
}
