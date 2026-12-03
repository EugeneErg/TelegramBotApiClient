<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;

/**
 * A kind of rich text this version of the library does not know yet.
 */
final readonly class UnsupportedRichText implements RichText
{
    /**
     * @param array<string, mixed> $data the raw object
     */
    public function __construct(public string $type, public array $data) {}

    public function plainText(): string
    {
        return '';
    }
}
