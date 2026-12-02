<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tools\Generator\Spec;

use InvalidArgumentException;
use JsonException;

/**
 * Machine-readable Bot API specification
 * (format of https://github.com/PaulSonOfLars/telegram-bot-api-spec).
 */
final readonly class ApiSpec
{
    /**
     * @param array<string, TypeSpec> $types
     * @param array<string, MethodSpec> $methods
     */
    public function __construct(
        public string $version,
        public string $releaseDate,
        public array $types,
        public array $methods,
    ) {}

    public static function fromJson(string $json): self
    {
        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException('Specification is not valid JSON: ' . $exception->getMessage(), 0, $exception);
        }

        $data = self::map($data, 'specification');
        $types = [];
        $methods = [];

        foreach (self::map($data['types'] ?? null, 'types') as $name => $type) {
            $type = self::map($type, 'type ' . $name);
            $types[$name] = new TypeSpec(
                self::string($type['name'] ?? null, 'type name'),
                self::string($type['href'] ?? null, 'type href'),
                self::strings($type['description'] ?? [], 'type description'),
                self::fields($type['fields'] ?? [], $name),
                self::strings($type['subtypes'] ?? [], 'subtypes'),
            );
        }

        foreach (self::map($data['methods'] ?? null, 'methods') as $name => $method) {
            $method = self::map($method, 'method ' . $name);
            $returns = self::strings($method['returns'] ?? null, 'returns of ' . $name);

            if ($returns === []) {
                throw new InvalidArgumentException(sprintf('Method %s has no return type.', $name));
            }

            $methods[$name] = new MethodSpec(
                self::string($method['name'] ?? null, 'method name'),
                self::string($method['href'] ?? null, 'method href'),
                self::strings($method['description'] ?? [], 'method description'),
                $returns,
                self::fields($method['fields'] ?? [], $name),
            );
        }

        return new self(
            self::string($data['version'] ?? null, 'version'),
            self::string($data['release_date'] ?? null, 'release_date'),
            $types,
            $methods,
        );
    }

    public function type(string $name): TypeSpec
    {
        return $this->types[$name] ?? throw new InvalidArgumentException(sprintf('Unknown type %s.', $name));
    }

    /**
     * @return list<FieldSpec>
     */
    private static function fields(mixed $value, string $owner): array
    {
        $fields = [];

        foreach (self::list($value, 'fields of ' . $owner) as $field) {
            $field = self::map($field, 'field of ' . $owner);
            $types = self::strings($field['types'] ?? null, 'field types of ' . $owner);

            if ($types === []) {
                throw new InvalidArgumentException(sprintf('Field of %s has no type.', $owner));
            }

            $fields[] = new FieldSpec(
                self::string($field['name'] ?? null, 'field name of ' . $owner),
                $types,
                ($field['required'] ?? false) === true,
                self::string($field['description'] ?? '', 'field description of ' . $owner),
            );
        }

        return $fields;
    }

    /**
     * @return array<string, mixed>
     */
    private static function map(mixed $value, string $what): array
    {
        if (!is_array($value)) {
            throw new InvalidArgumentException(sprintf('Invalid %s: object expected.', $what));
        }

        $result = [];

        foreach ($value as $key => $item) {
            $result[(string) $key] = $item;
        }

        return $result;
    }

    /**
     * @return list<mixed>
     */
    private static function list(mixed $value, string $what): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            throw new InvalidArgumentException(sprintf('Invalid %s: list expected.', $what));
        }

        return $value;
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $value, string $what): array
    {
        return array_map(static fn(mixed $item): string => self::string($item, $what), self::list($value, $what));
    }

    private static function string(mixed $value, string $what): string
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException(sprintf('Invalid %s: string expected.', $what));
        }

        return $value;
    }
}
