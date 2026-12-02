<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Text\Entity;

/**
 * Monowidth block, optionally with a programming language for syntax highlighting.
 */
final readonly class Pre extends MessageEntity
{
    public function __construct(int $offset, int $length, public ?string $language = null)
    {
        parent::__construct($offset, $length);
    }
}
