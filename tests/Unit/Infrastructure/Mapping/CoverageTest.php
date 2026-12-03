<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Coverage;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Coverage\CoverageReport;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\ApiSpec;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\FieldSpec;
use PHPUnit\Framework\TestCase;

/**
 * Keeps the domain model honest about what it covers: every field of every Bot API type
 * and method it works with must have a status, so new API fields fail the build.
 */
final class CoverageTest extends TestCase
{
    private const STATUS_PATTERN = '/^(mapped|pending:[23]|ignored:.+)$/D';

    private static ?ApiSpec $spec = null;

    public function testTypesListEveryFieldOfTheSpecification(): void
    {
        foreach (Coverage::TYPES as $type => $fields) {
            $expected = array_map(static fn(FieldSpec $field): string => $field->name, self::spec()->type($type)->fields);

            self::assertEqualsCanonicalizing($expected, array_keys($fields), 'Fields of ' . $type);
        }
    }

    public function testMethodsListEveryParameterOfTheSpecification(): void
    {
        foreach (Coverage::METHODS as $method => $parameters) {
            $spec = self::spec()->methods[$method] ?? null;
            self::assertNotNull($spec, 'Unknown method ' . $method);

            self::assertEqualsCanonicalizing(
                array_map(static fn(FieldSpec $field): string => $field->name, $spec->fields),
                array_keys($parameters),
                'Parameters of ' . $method,
            );
        }
    }

    public function testRegistryMatchesTheSpecification(): void
    {
        $report = CoverageReport::compare(self::spec(), Coverage::TYPES, Coverage::METHODS);

        self::assertTrue($report->isComplete(), $report->toMarkdown());
    }

    public function testStatusesAreValid(): void
    {
        foreach ([...Coverage::TYPES, ...Coverage::METHODS] as $owner => $fields) {
            foreach ($fields as $field => $status) {
                self::assertMatchesRegularExpression(self::STATUS_PATTERN, $status, $owner . '.' . $field);
            }
        }
    }

    /**
     * A mapped field can only refer to types whose own fields are accounted for.
     */
    public function testMappedFieldsReferToCoveredTypes(): void
    {
        $missing = [];
        $owners = [];

        foreach (Coverage::TYPES as $type => $fields) {
            $owners[] = [$type, self::spec()->type($type)->fields, $fields];
        }

        foreach (Coverage::METHODS as $method => $fields) {
            $owners[] = [$method, self::spec()->methods[$method]->fields ?? [], $fields];
        }

        foreach ($owners as [$owner, $specFields, $statuses]) {
            foreach ($specFields as $field) {
                if (($statuses[$field->name] ?? null) !== 'mapped') {
                    continue;
                }

                foreach ($this->referencedTypes($field) as $type) {
                    if (!isset(Coverage::TYPES[$type])) {
                        $missing[] = $owner . '.' . $field->name . ' -> ' . $type;
                    }
                }
            }
        }

        self::assertSame([], $missing);
    }

    public function testUpdateTypeEnumMatchesSpecification(): void
    {
        $expected = array_values(array_filter(
            array_map(static fn(FieldSpec $field): string => $field->name, self::spec()->type('Update')->fields),
            static fn(string $name): bool => $name !== 'update_id',
        ));

        self::assertSame($expected, array_map(static fn(UpdateType $type): string => $type->value, UpdateType::cases()));
    }

    public function testReportsProgress(): void
    {
        $statuses = array_merge(...array_values(array_map('array_values', [...Coverage::TYPES, ...Coverage::METHODS])));
        $mapped = count(array_filter($statuses, static fn(string $status): bool => $status === 'mapped'));

        self::assertGreaterThan(500, $mapped);
    }

    /**
     * @return list<string> object types referenced by the field, unions expanded to their members
     */
    private function referencedTypes(FieldSpec $field): array
    {
        $result = [];

        foreach ($field->types as $type) {
            $type = (string) preg_replace('/^(Array of )+/', '', $type);
            $spec = self::spec()->types[$type] ?? null;

            if ($spec === null || $type === 'InputFile') {
                continue;
            }

            if ($spec->isUnion()) {
                foreach ($spec->subtypes as $subtype) {
                    if (isset(self::spec()->types[$subtype])) {
                        $result[] = $subtype;
                    }
                }
            } else {
                $result[] = $type;
            }
        }

        return $result;
    }

    private static function spec(): ApiSpec
    {
        if (self::$spec === null) {
            $json = file_get_contents(dirname(__DIR__, 4) . '/tools/spec/api.json');
            self::assertIsString($json);
            self::$spec = ApiSpec::fromJson($json);
        }

        return self::$spec;
    }
}
