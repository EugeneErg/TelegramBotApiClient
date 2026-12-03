<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type;

/**
 * @internal
 */
enum ScalarType: string implements TypeRef
{
    case Int = 'int';
    case Float = 'float';
    case String = 'string';
    case Bool = 'bool';
    case True = 'true';

    public function accepts(mixed $value): bool
    {
        return match ($this) {
            self::Int => is_int($value),
            self::Float => is_int($value) || is_float($value),
            self::String => is_string($value),
            self::Bool => is_bool($value),
            self::True => $value === true,
        };
    }

    public function describe(): string
    {
        return $this->value;
    }
}
