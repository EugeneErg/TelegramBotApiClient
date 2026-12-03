<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tools\Generator\Coverage;

use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\ApiSpec;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\FieldSpec;

/**
 * What the coverage registry is missing against a specification: new methods and fields, and entries the
 * specification no longer has.
 */
final readonly class CoverageReport
{
    /**
     * @param list<string> $newMethods
     * @param list<string> $removedMethods
     * @param list<string> $removedTypes
     * @param array<string, list<string>> $newFields owner => fields
     * @param array<string, list<string>> $removedFields owner => fields
     */
    public function __construct(
        public string $version,
        public array $newMethods,
        public array $removedMethods,
        public array $removedTypes,
        public array $newFields,
        public array $removedFields,
    ) {}

    /**
     * @param array<string, array<string, string>> $types
     * @param array<string, array<string, string>> $methods
     */
    public static function compare(ApiSpec $spec, array $types, array $methods): self
    {
        $newFields = [];
        $removedFields = [];
        $removedTypes = [];

        $owners = [];

        foreach ($types as $type => $fields) {
            if (!isset($spec->types[$type])) {
                $removedTypes[] = $type;

                continue;
            }

            $owners[$type] = [$spec->types[$type]->fields, $fields];
        }

        foreach ($methods as $method => $fields) {
            if (isset($spec->methods[$method])) {
                $owners[$method] = [$spec->methods[$method]->fields, $fields];
            }
        }

        foreach ($owners as $owner => [$specFields, $statuses]) {
            $names = array_map(static fn(FieldSpec $field): string => $field->name, $specFields);
            $added = array_values(array_diff($names, array_keys($statuses)));
            $removed = array_values(array_diff(array_keys($statuses), $names));

            if ($added !== []) {
                $newFields[$owner] = $added;
            }

            if ($removed !== []) {
                $removedFields[$owner] = $removed;
            }
        }

        return new self(
            $spec->version,
            array_values(array_diff(array_keys($spec->methods), array_keys($methods))),
            array_values(array_diff(array_keys($methods), array_keys($spec->methods))),
            $removedTypes,
            $newFields,
            $removedFields,
        );
    }

    public function isComplete(): bool
    {
        return $this->newMethods === []
            && $this->removedMethods === []
            && $this->removedTypes === []
            && $this->newFields === []
            && $this->removedFields === [];
    }

    public function toMarkdown(): string
    {
        if ($this->isComplete()) {
            return sprintf("The coverage registry matches %s.\n", $this->version);
        }

        $lines = [sprintf('What the coverage registry is missing against %s:', $this->version), ''];

        foreach ([
            'New methods' => self::names($this->newMethods),
            'New fields' => self::fields($this->newFields),
            'Removed methods' => self::names($this->removedMethods),
            'Removed types' => self::names($this->removedTypes),
            'Removed fields' => self::fields($this->removedFields),
        ] as $title => $items) {
            if ($items !== []) {
                array_push($lines, '### ' . $title, '', ...$items);
                $lines[] = '';
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param list<string> $names
     *
     * @return list<string>
     */
    private static function names(array $names): array
    {
        return array_map(static fn(string $name): string => sprintf('- `%s`', $name), $names);
    }

    /**
     * @param array<string, list<string>> $fields
     *
     * @return list<string>
     */
    private static function fields(array $fields): array
    {
        $lines = [];

        foreach ($fields as $owner => $names) {
            $lines[] = sprintf('- `%s`: %s', $owner, implode(', ', array_map(static fn(string $name): string => '`' . $name . '`', $names)));
        }

        return $lines;
    }
}
