<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tools\Generator\Render;

use EugeneErg\TelegramBotApiClient\Tools\Generator\Naming;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\TypeSpec;
use EugeneErg\TelegramBotApiClient\Tools\Generator\UnionModel;
use LogicException;

/**
 * Renders Bot API objects as readonly value objects and polymorphic types as interfaces.
 */
final class TypeRenderer extends PhpRenderer
{
    public function renderObject(TypeSpec $type): string
    {
        $fields = $this->model->constructorOrder($this->model->fields($type));
        $interfaces = $this->model->interfaces($type->name);
        $doc = [
            ...$this->descriptionLines($type->description),
            '',
            $this->generatedNote(),
            '',
            '@see ' . $type->href,
        ];

        $body = '';

        foreach ($this->model->constants($type->name) as $field => $value) {
            $body .= '    public const ' . Naming::constant($field) . ' = ' . $this->export($value) . ";\n";
        }

        if ($fields !== []) {
            $body .= ($body === '' ? '' : "\n")
                . $this->docBlock($this->paramDocs($fields), '    ')
                . '    public function __construct' . $this->parameterList($this->parameters($fields, true), '    ') . " {}\n";
        }

        $declaration = 'final readonly class ' . $type->name
            . ($interfaces === [] ? '' : ' implements ' . implode(', ', $interfaces));

        return $this->file(
            self::TYPE_NAMESPACE,
            [],
            $this->docBlock($doc) . $declaration . ($body === '' ? " {}\n" : "\n{\n" . $body . "}\n"),
        );
    }

    public function renderInterface(UnionModel $union): string
    {
        $doc = [
            ...$this->descriptionLines($union->spec->description),
            '',
            $this->generatedNote(),
            '',
            '@see ' . $union->spec->href,
        ];
        $members = [...$union->members, ...($union->fallback === null ? [] : [$union->fallback])];

        if ($members !== []) {
            $doc[] = '';
            $doc[] = '@phpstan-sealed ' . implode('|', $members);
        }

        return $this->file(self::TYPE_NAMESPACE, [], $this->docBlock($doc) . 'interface ' . $union->spec->name . " {}\n");
    }

    /**
     * A variant of the union that appeared in a newer Bot API version; keeps the raw data.
     */
    public function renderFallback(UnionModel $union): string
    {
        $name = $union->fallback ?? throw new LogicException('Union has no fallback type.');
        $discriminator = $union->discriminator ?? throw new LogicException('Union has no discriminator.');
        $property = Naming::camel($discriminator);
        $doc = [
            sprintf('A variant of %s that is unknown to this library version.', $union->spec->name),
            '',
            $this->generatedNote(),
        ];

        $body = '    /**' . "\n"
            . '     * @param array<string, mixed> $data the object exactly as received from Telegram' . "\n"
            . '     */' . "\n"
            . '    public function __construct(' . "\n"
            . '        public string $' . $property . ",\n"
            . '        public array $data,' . "\n"
            . '    ) {}' . "\n\n"
            . '    public function getDiscriminator(): string' . "\n"
            . '    {' . "\n"
            . '        return $this->' . $property . ";\n"
            . '    }' . "\n\n"
            . '    public function getData(): array' . "\n"
            . '    {' . "\n"
            . '        return $this->data;' . "\n"
            . '    }' . "\n";

        return $this->file(
            self::TYPE_NAMESPACE,
            [],
            $this->docBlock($doc) . 'final readonly class ' . $name . ' implements ' . $union->spec->name . ", UnknownVariantInterface\n{\n" . $body . "}\n",
        );
    }
}
