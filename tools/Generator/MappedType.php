<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tools\Generator;

/**
 * A Bot API type expressed in the three forms the generated code needs.
 */
final readonly class MappedType
{
    /**
     * @param string $wire type expression for the serialization schema, e.g. "list<PhotoSize>"
     * @param string $native native PHP type declaration, e.g. "array" or "?User"
     * @param string $doc PHPDoc type, e.g. "list<PhotoSize>|null"
     * @param list<string> $references names of Bot API types used (for "use" statements)
     */
    public function __construct(
        public string $wire,
        public string $native,
        public string $doc,
        public array $references,
    ) {}

    /**
     * Whether the PHPDoc type carries more information than the native type.
     */
    public function needsDoc(): bool
    {
        return $this->doc !== $this->native;
    }
}
