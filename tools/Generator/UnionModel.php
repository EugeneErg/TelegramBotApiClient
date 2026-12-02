<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tools\Generator;

use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\TypeSpec;

/**
 * An abstract Bot API type and the rules to pick its concrete variant.
 */
final readonly class UnionModel
{
    /**
     * @param list<string> $members object types implementing the union interface
     * @param list<string> $alternatives non-object spec types, e.g. "String" or "Array of RichText"
     * @param ?string $discriminator wire name of the field that tells variants apart
     * @param array<int|string, string> $variants discriminator value => type name
     */
    public function __construct(
        public TypeSpec $spec,
        public array $members,
        public array $alternatives,
        public ?string $discriminator,
        public array $variants,
        public ?string $default,
        public ?string $fallback,
    ) {}
}
