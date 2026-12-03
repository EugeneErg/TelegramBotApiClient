<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type;

/**
 * A Bot API object type or an abstract (polymorphic) type, referenced by its name, e.g. "Message".
 *
 * @internal
 */
final readonly class NamedType implements TypeRef
{
    public function __construct(public string $name) {}

    public function describe(): string
    {
        return $this->name;
    }
}
