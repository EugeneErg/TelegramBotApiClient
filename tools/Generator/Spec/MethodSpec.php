<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tools\Generator\Spec;

final readonly class MethodSpec
{
    /**
     * @param list<string> $description
     * @param non-empty-list<string> $returns
     * @param list<FieldSpec> $fields
     */
    public function __construct(
        public string $name,
        public string $href,
        public array $description,
        public array $returns,
        public array $fields,
    ) {}
}
