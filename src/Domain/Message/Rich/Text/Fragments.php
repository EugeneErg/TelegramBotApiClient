<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

/**
 * Consecutive parts of rich text.
 */
final readonly class Fragments implements RichText
{
    /** @var list<RichText> */
    public array $parts;

    public function __construct(RichText ...$parts)
    {
        Elements::check($parts, 'Rich text parts', RichText::class);
        $this->parts = array_values($parts);
    }

    public function plainText(): string
    {
        return implode('', array_map(static fn(RichText $part): string => $part->plainText(), $this->parts));
    }
}
