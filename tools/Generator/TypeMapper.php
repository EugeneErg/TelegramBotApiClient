<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tools\Generator;

use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\FieldSpec;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\MethodSpec;

/**
 * Maps specification types ("Integer", "Array of PhotoSize", ...) to schema, native and PHPDoc types.
 */
final readonly class TypeMapper
{
    private const SCALARS = [
        'Integer' => 'int',
        'Float' => 'float',
        'String' => 'string',
        'Boolean' => 'bool',
        'True' => 'true',
    ];

    private const ARRAY_PREFIX = 'Array of ';

    public function __construct(private ApiModel $model) {}

    public function field(FieldSpec $field): MappedType
    {
        $types = $this->model->acceptsUpload($field) ? ['InputFile', 'String'] : $field->types;

        return $this->map($types, !$field->required);
    }

    public function result(MethodSpec $method): MappedType
    {
        return $this->map($method->returns, false);
    }

    /**
     * @param non-empty-list<string> $types
     */
    public function map(array $types, bool $nullable): MappedType
    {
        $parts = array_map($this->single(...), $types);
        $natives = [];
        $references = [];

        foreach ($parts as $part) {
            foreach (explode('|', $part->native) as $native) {
                $natives[$native] = $native;
            }

            $references = [...$references, ...$part->references];
        }

        $natives = array_values($natives);
        $doc = implode('|', array_map(static fn(MappedType $part): string => $part->doc, $parts));

        if ($nullable) {
            $native = count($natives) === 1 ? '?' . $natives[0] : implode('|', $natives) . '|null';
            $doc .= '|null';
        } else {
            $native = implode('|', $natives);
        }

        return new MappedType(
            implode('|', array_map(static fn(MappedType $part): string => $part->wire, $parts)),
            $native,
            $doc,
            array_values(array_unique($references)),
        );
    }

    public function single(string $type): MappedType
    {
        if (str_starts_with($type, self::ARRAY_PREFIX)) {
            $item = $this->single(substr($type, strlen(self::ARRAY_PREFIX)));

            return new MappedType('list<' . $item->wire . '>', 'array', 'list<' . $item->doc . '>', $item->references);
        }

        $scalar = self::SCALARS[$type] ?? null;

        if ($scalar !== null) {
            return new MappedType($scalar, $scalar, $scalar, []);
        }

        $union = $this->model->union($type);

        if ($union !== null && $union->alternatives !== []) {
            $natives = [$type];
            $docs = [$type];

            foreach ($union->alternatives as $alternative) {
                if (str_starts_with($alternative, self::ARRAY_PREFIX)) {
                    // Recursive structures (e.g. an array of RichText) are not expressible in PHPDoc.
                    $natives[] = 'array';
                    $docs[] = 'list<mixed>';
                } else {
                    $mapped = $this->single($alternative);
                    $natives[] = $mapped->native;
                    $docs[] = $mapped->doc;
                }
            }

            return new MappedType($type, implode('|', array_unique($natives)), implode('|', array_unique($docs)), [$type]);
        }

        return new MappedType($type, $type, $type, [$type]);
    }
}
