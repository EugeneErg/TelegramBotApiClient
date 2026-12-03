<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Serialization;

use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\TypeRef;

/**
 * Abstract Bot API type whose concrete variant is chosen by the value of a discriminator field.
 *
 * @internal
 */
final readonly class UnionDefinition
{
    /**
     * @param array<int|string, string> $variants discriminator value => type name
     * @param ?string $default type used when the discriminator value is absent from $variants
     * @param ?string $fallback type that keeps unknown variants (added in newer Bot API versions) as raw data
     * @param list<TypeRef> $alternatives non-object representations, e.g. a plain string
     */
    public function __construct(
        public string $name,
        public string $discriminator,
        public array $variants,
        public ?string $default = null,
        public ?string $fallback = null,
        public array $alternatives = [],
    ) {}

    public function resolve(mixed $discriminatorValue): ?string
    {
        if (is_string($discriminatorValue) || is_int($discriminatorValue)) {
            $variant = $this->variants[(string) $discriminatorValue] ?? null;

            if ($variant !== null) {
                return $variant;
            }
        }

        return $this->default ?? $this->fallback;
    }
}
