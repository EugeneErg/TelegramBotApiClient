<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tools\Generator\Render;

use EugeneErg\TelegramBotApiClient\Tools\Generator\Naming;

/**
 * Renders the UpdateType enum: every optional field of Update is a kind of update.
 */
final class UpdateTypeRenderer extends PhpRenderer
{
    public const NAMESPACE = self::ROOT_NAMESPACE . '\Domain\Enum';

    public function render(): string
    {
        $update = $this->model->spec->type('Update');
        $cases = '';
        $arms = '';

        foreach ($update->fields as $field) {
            if ($field->required) {
                continue;
            }

            $case = Naming::pascal($field->name);
            $description = $this->sanitize((string) preg_replace('/^Optional\.\s*/', '', $field->description));
            $cases .= $this->docBlock([$description], '    ') . '    case ' . $case . ' = ' . $this->export($field->name) . ";\n";
            $arms .= '            $update->' . Naming::camel($field->name) . ' !== null => self::' . $case . ",\n";
        }

        $doc = [
            'Kinds of updates, usable as allowed_updates of getUpdates and setWebhook.',
            '',
            $this->generatedNote(),
            '',
            '@see ' . $update->href,
        ];

        $body = $cases
            . "\n"
            . "    /**\n"
            . "     * Kind of the given update; null if it carries a kind unknown to this library version.\n"
            . "     */\n"
            . "    public static function of(Update \$update): ?self\n"
            . "    {\n"
            . "        return match (true) {\n"
            . $arms
            . "            default => null,\n"
            . "        };\n"
            . "    }\n";

        return $this->file(
            self::NAMESPACE,
            [self::TYPE_NAMESPACE . '\Update'],
            $this->docBlock($doc) . "enum UpdateType: string\n{\n" . $body . "}\n",
        );
    }
}
