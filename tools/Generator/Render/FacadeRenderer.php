<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tools\Generator\Render;

use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\FieldSpec;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\MethodSpec;

/**
 * Renders the RawApiMethods trait: one typed method per Bot API method.
 */
final class FacadeRenderer extends PhpRenderer
{
    public const NAMESPACE = self::ROOT_NAMESPACE . '\Infrastructure\Raw';

    public function render(): string
    {
        $uses = [
            self::METHOD_NAMESPACE . '\MethodInterface',
            self::ROOT_NAMESPACE . '\Domain\Exception\TelegramExceptionInterface',
        ];
        $methods = [];

        foreach ($this->model->methods() as $method) {
            $methods[] = $this->renderMethod($method, $uses);
        }

        $doc = [
            'Typed shortcuts for every Bot API method (wire-level, see RawApi).',
            '',
            $this->generatedNote(),
        ];

        $body = implode("\n", $methods)
            . "\n"
            . "    /**\n"
            . "     * @template TResult\n"
            . "     *\n"
            . "     * @param MethodInterface<TResult> \$method\n"
            . "     *\n"
            . "     * @throws TelegramExceptionInterface\n"
            . "     *\n"
            . "     * @return TResult\n"
            . "     */\n"
            . "    abstract public function call(MethodInterface \$method): mixed;\n";

        return $this->file(self::NAMESPACE, $uses, $this->docBlock($doc) . "trait RawApiMethods\n{\n" . $body . "}\n");
    }

    /**
     * @param list<string> $uses
     */
    private function renderMethod(MethodSpec $method, array &$uses): string
    {
        $fields = $this->model->constructorOrder($method->fields);
        $result = $this->mapper->result($method);
        $class = MethodRenderer::className($method);
        $uses[] = self::METHOD_NAMESPACE . '\\' . $class;
        $uses = [
            ...$uses,
            ...$this->typeImports([$result, ...array_map(fn(FieldSpec $field) => $this->mapper->field($field), $fields)]),
        ];

        $doc = [
            ...$this->descriptionLines($method->description),
            '',
            ...$this->paramDocs($fields),
            '',
            '@throws TelegramExceptionInterface',
            '',
            ...($result->needsDoc() ? ['@return ' . $result->doc, ''] : []),
            '@see ' . $method->href,
        ];

        $arguments = array_map(
            fn(FieldSpec $field): string => $this->paramName($field) . ': $' . $this->paramName($field),
            $fields,
        );
        $call = $arguments === []
            ? 'new ' . $class . '()'
            : 'new ' . $class . $this->parameterList($arguments, '        ');

        return $this->docBlock($doc, '    ')
            . '    public function ' . $method->name . $this->parameterList($this->parameters($fields, false), '    ')
            . ': ' . $result->native . ($fields === [] ? "\n    {\n" : " {\n")
            . '        return $this->call(' . $call . ");\n"
            . "    }\n";
    }
}
