<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Serialization;

use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\TypeRef;

/**
 * @internal
 */
final readonly class FieldDefinition
{
    public function __construct(
        public string $wireName,
        public string $property,
        public TypeRef $type,
        public bool $required,
    ) {}
}
