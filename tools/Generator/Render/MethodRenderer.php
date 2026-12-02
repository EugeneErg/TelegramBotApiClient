<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tools\Generator\Render;

use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\FieldSpec;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\MethodSpec;

/**
 * Renders a Bot API method as an immutable request object.
 */
final class MethodRenderer extends PhpRenderer
{
    public static function className(MethodSpec $method): string
    {
        return ucfirst($method->name);
    }

    public function render(MethodSpec $method): string
    {
        $fields = $this->model->constructorOrder($method->fields);
        $result = $this->mapper->result($method);
        $types = [$result, ...array_map(fn(FieldSpec $field) => $this->mapper->field($field), $fields)];
        $doc = [
            ...$this->descriptionLines($method->description),
            '',
            $this->generatedNote(),
            '',
            '@see ' . $method->href,
            '',
            '@implements MethodInterface<' . $result->doc . '>',
        ];

        $body = '';

        if ($fields !== []) {
            $body .= $this->docBlock($this->paramDocs($fields), '    ')
                . '    public function __construct' . $this->parameterList($this->parameters($fields, true), '    ') . " {}\n\n";
        }

        $body .= "    public static function getName(): string\n    {\n        return " . $this->export($method->name) . ";\n    }\n";

        return $this->file(
            self::METHOD_NAMESPACE,
            $this->typeImports($types),
            $this->docBlock($doc) . 'final readonly class ' . self::className($method) . " implements MethodInterface\n{\n" . $body . "}\n",
        );
    }
}
