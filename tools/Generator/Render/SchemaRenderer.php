<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tools\Generator\Render;

use EugeneErg\TelegramBotApiClient\Tools\Generator\Naming;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\FieldSpec;

/**
 * Renders the wire-level schema used by the hydrator and the normalizer.
 */
final class SchemaRenderer extends PhpRenderer
{
    public const NAMESPACE = self::ROOT_NAMESPACE . '\Infrastructure\Serialization';

    public function render(): string
    {
        $types = '';

        foreach ($this->model->objectTypes() as $type) {
            $types .= '        ' . $this->export($type->name) . ' => ' . $this->fieldMap($this->model->fields($type), '        ') . ",\n";
        }

        $constants = '';

        foreach ($this->model->allConstants() as $type => $fields) {
            $pairs = [];

            foreach ($fields as $field => $value) {
                $pairs[] = $this->export($field) . ' => ' . $this->export($value);
            }

            $constants .= '        ' . $this->export($type) . ' => [' . implode(', ', $pairs) . "],\n";
        }

        $unions = '';

        foreach ($this->model->unions() as $name => $union) {
            if ($union->discriminator === null) {
                continue;
            }

            $variants = '';

            foreach ($union->variants as $value => $variant) {
                $variants .= '                ' . $this->export((string) $value) . ' => ' . $this->export($variant) . ",\n";
            }

            $alternatives = array_map(fn(string $alternative): string => $this->export($this->mapper->single($alternative)->wire), $union->alternatives);

            $unions .= '        ' . $this->export($name) . " => [\n"
                . "            'discriminator' => " . $this->export($union->discriminator) . ",\n"
                . "            'variants' => [\n" . $variants . "            ],\n"
                . "            'default' => " . ($union->default === null ? 'null' : $this->export($union->default)) . ",\n"
                . "            'fallback' => " . ($union->fallback === null ? 'null' : $this->export($union->fallback)) . ",\n"
                . "            'alternatives' => [" . implode(', ', $alternatives) . "],\n"
                . "        ],\n";
        }

        $methods = '';

        foreach ($this->model->methods() as $method) {
            $methods .= '        ' . $this->export($method->name) . " => [\n"
                . "            'returns' => " . $this->export($this->mapper->result($method)->wire) . ",\n"
                . "            'parameters' => " . $this->fieldMap($method->fields, '            ') . ",\n"
                . "        ],\n";
        }

        $doc = [
            'Wire-level schema of ' . $this->model->spec->version . ' (' . $this->model->spec->releaseDate . ').',
            '',
            $this->generatedNote(),
            '',
            '@phpstan-import-type FieldMap from Schema',
            '@phpstan-import-type UnionMap from Schema',
            '@phpstan-import-type MethodMap from Schema',
            '',
            '@internal',
        ];

        $body = '    public const VERSION = ' . $this->export($this->model->spec->version) . ";\n"
            . '    public const RELEASE_DATE = ' . $this->export($this->model->spec->releaseDate) . ";\n\n"
            . "    /** @var array<string, FieldMap> */\n"
            . "    public const TYPES = [\n" . $types . "    ];\n\n"
            . "    /** @var array<string, array<string, string>> */\n"
            . "    public const CONSTANTS = [\n" . $constants . "    ];\n\n"
            . "    /** @var array<string, UnionMap> */\n"
            . "    public const UNIONS = [\n" . $unions . "    ];\n\n"
            . "    /** @var array<string, MethodMap> */\n"
            . "    public const METHODS = [\n" . $methods . "    ];\n";

        return $this->file(self::NAMESPACE, [], $this->docBlock($doc) . "final class GeneratedSchema\n{\n" . $body . "}\n");
    }

    /**
     * @param list<FieldSpec> $fields
     */
    private function fieldMap(array $fields, string $indent): string
    {
        if ($fields === []) {
            return '[]';
        }

        $result = "[\n";

        foreach ($fields as $field) {
            $result .= $indent . '    ' . $this->export($field->name) . ' => ['
                . $this->export(Naming::camel($field->name)) . ', '
                . $this->export($this->mapper->field($field)->wire) . ', '
                . ($field->required ? 'true' : 'false') . "],\n";
        }

        return $result . $indent . ']';
    }
}
