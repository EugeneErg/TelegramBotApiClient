<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type;

use InvalidArgumentException;

/**
 * @internal
 */
final readonly class UnionType implements TypeRef
{
    /** @var non-empty-list<TypeRef> */
    public array $types;

    public function __construct(TypeRef ...$types)
    {
        if (count($types) < 2) {
            throw new InvalidArgumentException('Union type must consist of at least two types.');
        }

        $this->types = array_values($types);
    }

    public function describe(): string
    {
        return implode('|', array_map(static fn(TypeRef $type): string => $type->describe(), $this->types));
    }
}
