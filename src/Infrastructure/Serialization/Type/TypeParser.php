<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type;

use InvalidArgumentException;

/**
 * Parses type expressions used by the schema: "int", "Message", "list<list<PhotoSize>>", "int|string".
 *
 * @internal
 */
final class TypeParser
{
    /** @var array<string, TypeRef> */
    private array $cache = [];

    public function parse(string $expression): TypeRef
    {
        return $this->cache[$expression] ??= $this->doParse($expression);
    }

    private function doParse(string $expression): TypeRef
    {
        $parts = $this->splitUnion($expression);

        if (count($parts) > 1) {
            return new UnionType(...array_map($this->parse(...), $parts));
        }

        if (str_starts_with($expression, 'list<') && str_ends_with($expression, '>')) {
            return new ListType($this->parse(substr($expression, 5, -1)));
        }

        $scalar = ScalarType::tryFrom($expression);

        if ($scalar !== null) {
            return $scalar;
        }

        if (preg_match('/^[A-Z][A-Za-z0-9]*$/D', $expression) !== 1) {
            throw new InvalidArgumentException(sprintf('Invalid type expression "%s".', $expression));
        }

        return new NamedType($expression);
    }

    /**
     * @return non-empty-list<string>
     */
    private function splitUnion(string $expression): array
    {
        $parts = [];
        $depth = 0;
        $current = '';

        foreach (str_split($expression) as $char) {
            if ($char === '|' && $depth === 0) {
                $parts[] = $current;
                $current = '';

                continue;
            }

            $depth += match ($char) {
                '<' => 1,
                '>' => -1,
                default => 0,
            };

            // @infection-ignore-all a closing bracket without an opening one also fails as a part, with the same message
            if ($depth < 0) {
                throw new InvalidArgumentException(sprintf('Invalid type expression "%s".', $expression));
            }

            $current .= $char;
        }

        // @infection-ignore-all an unclosed expression also fails as a part, with the same message
        if ($depth !== 0) {
            throw new InvalidArgumentException(sprintf('Invalid type expression "%s".', $expression));
        }

        $parts[] = $current;

        foreach ($parts as $part) {
            if ($part === '') {
                throw new InvalidArgumentException(sprintf('Invalid type expression "%s".', $expression));
            }
        }

        return $parts;
    }
}
