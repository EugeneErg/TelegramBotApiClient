<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tools\Generator\Spec;

final readonly class TypeSpec
{
    /**
     * @param list<string> $description
     * @param list<FieldSpec> $fields
     * @param list<string> $subtypes non-empty for abstract (polymorphic) types
     */
    public function __construct(
        public string $name,
        public string $href,
        public array $description,
        public array $fields,
        public array $subtypes,
    ) {}

    public function isUnion(): bool
    {
        return $this->subtypes !== [];
    }
}
