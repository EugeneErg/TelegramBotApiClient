<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

/**
 * A kind of block this version of the library does not know yet.
 */
final readonly class UnsupportedBlock implements RichBlock
{
    /**
     * @param array<string, mixed> $data the raw object
     */
    public function __construct(public string $type, public array $data) {}
}
