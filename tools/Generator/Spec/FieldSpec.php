<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tools\Generator\Spec;

final readonly class FieldSpec
{
    /**
     * @param non-empty-list<string> $types e.g. ["Integer", "String"] or ["Array of PhotoSize"]
     */
    public function __construct(
        public string $name,
        public array $types,
        public bool $required,
        public string $description,
    ) {}
}
