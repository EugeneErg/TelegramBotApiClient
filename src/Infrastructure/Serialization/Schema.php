<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Serialization;

use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputFile;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\TypeParser;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\TypeRef;

/**
 * Wire-level description of Bot API types and methods: field names, field types and polymorphism rules.
 *
 * @phpstan-type FieldMap array<string, array{0: string, 1: string, 2: bool}>
 * @phpstan-type UnionMap array{discriminator: string, variants: array<int|string, string>, default: ?string, fallback: ?string, alternatives: list<string>}
 * @phpstan-type MethodMap array{returns: string, parameters: FieldMap}
 *
 * @internal
 */
final class Schema
{
    private const RAW_TYPE_NAMESPACE = 'EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type';

    private readonly TypeParser $parser;

    /** @var array<string, list<FieldDefinition>> */
    private array $fieldCache = [];

    /** @var array<string, UnionDefinition|null> */
    private array $unionCache = [];

    /**
     * @param array<string, FieldMap> $types type name => wire field name => [property, type, required]
     * @param array<string, array<string, string>> $constants type name => wire field name => constant value
     * @param array<string, UnionMap> $unions
     * @param array<string, MethodMap> $methods
     */
    public function __construct(
        private readonly array $types,
        private readonly array $constants,
        private readonly array $unions,
        private readonly array $methods,
        private readonly string $typeNamespace = self::RAW_TYPE_NAMESPACE,
    ) {
        $this->parser = new TypeParser();
    }

    public static function bundled(): self
    {
        return new self(
            GeneratedSchema::TYPES,
            GeneratedSchema::CONSTANTS,
            GeneratedSchema::UNIONS,
            GeneratedSchema::METHODS,
        );
    }

    public function parseType(string $expression): TypeRef
    {
        return $this->parser->parse($expression);
    }

    public function hasObject(string $typeName): bool
    {
        return isset($this->types[$typeName]);
    }

    /**
     * @return class-string
     */
    public function classOf(string $typeName): string
    {
        if ($typeName === 'InputFile') {
            return InputFile::class;
        }

        /** @var class-string */
        return $this->typeNamespace . '\\' . $typeName;
    }

    /**
     * Name of the Bot API object type implemented by the given object, if it is described in the schema.
     */
    public function typeNameOf(object $object): ?string
    {
        $class = $object::class;
        $prefix = $this->typeNamespace . '\\';

        if (!str_starts_with($class, $prefix)) {
            return null;
        }

        $name = substr($class, strlen($prefix));

        return isset($this->types[$name]) ? $name : null;
    }

    /**
     * @return list<FieldDefinition>
     */
    public function fields(string $typeName): array
    {
        return $this->fieldCache[$typeName] ??= $this->buildFields($this->types[$typeName] ?? []);
    }

    /**
     * @return array<string, string>
     */
    public function constants(string $typeName): array
    {
        return $this->constants[$typeName] ?? [];
    }

    public function union(string $name): ?UnionDefinition
    {
        if (!array_key_exists($name, $this->unionCache)) {
            $union = $this->unions[$name] ?? null;
            $this->unionCache[$name] = $union === null ? null : new UnionDefinition(
                $name,
                $union['discriminator'],
                $union['variants'],
                $union['default'],
                $union['fallback'],
                array_map($this->parser->parse(...), $union['alternatives']),
            );
        }

        return $this->unionCache[$name];
    }

    public function hasMethod(string $method): bool
    {
        return isset($this->methods[$method]);
    }

    /**
     * @return list<FieldDefinition>
     */
    public function methodParameters(string $method): array
    {
        return $this->fieldCache['@' . $method] ??= $this->buildFields($this->methods[$method]['parameters'] ?? []);
    }

    public function methodResult(string $method): ?TypeRef
    {
        $returns = $this->methods[$method]['returns'] ?? null;

        return $returns === null ? null : $this->parser->parse($returns);
    }

    /**
     * @return list<string>
     */
    public function typeNames(): array
    {
        return array_keys($this->types);
    }

    /**
     * @return list<string>
     */
    public function unionNames(): array
    {
        return array_keys($this->unions);
    }

    /**
     * @return list<string>
     */
    public function methodNames(): array
    {
        return array_keys($this->methods);
    }

    /**
     * @param FieldMap $fields
     *
     * @return list<FieldDefinition>
     */
    private function buildFields(array $fields): array
    {
        $definitions = [];

        foreach ($fields as $wireName => [$property, $type, $required]) {
            $definitions[] = new FieldDefinition($wireName, $property, $this->parser->parse($type), $required);
        }

        return $definitions;
    }
}
