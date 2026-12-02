<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tools\Generator;

use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\ApiSpec;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\FieldSpec;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\MethodSpec;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\TypeSpec;
use InvalidArgumentException;

/**
 * Generation model derived from the specification: polymorphism rules, constant fields,
 * implemented interfaces and fields that accept file uploads.
 */
final class ApiModel
{
    /** Types implemented by hand instead of being generated. */
    public const HANDWRITTEN_TYPES = ['InputFile'];

    /** Fields that may hold a discriminator constant. */
    private const DISCRIMINATOR_FIELDS = ['type', 'status', 'source'];

    private const CONSTANT_PATTERN = '/(?:always|must be) [“"]?([A-Za-z0-9_]+)[”"]?\.?\s*$/uD';

    /**
     * Polymorphic types whose variants have no common discriminator field.
     *
     * @var array<string, array{discriminator: string, variants: array<int|string, string>, default: string}>
     */
    private const SPECIAL_UNIONS = [
        // InaccessibleMessage is the only variant with "date" always equal to 0.
        'MaybeInaccessibleMessage' => [
            'discriminator' => 'date',
            'variants' => ['0' => 'InaccessibleMessage'],
            'default' => 'Message',
        ],
    ];

    /** @var array<string, UnionModel> */
    private array $unions = [];

    /** @var array<string, array<string, string>> type => wire field => value */
    private array $constants = [];

    /** @var array<string, list<string>> type => implemented union interfaces */
    private array $interfaces = [];

    /** @var array<string, true> */
    private array $fallbackNames = [];

    public function __construct(public readonly ApiSpec $spec)
    {
        $this->collectConstants();
        $this->collectUnions();
    }

    /**
     * @return list<TypeSpec>
     */
    public function objectTypes(): array
    {
        return array_values(array_filter(
            $this->spec->types,
            static fn(TypeSpec $type): bool => !$type->isUnion() && !in_array($type->name, self::HANDWRITTEN_TYPES, true),
        ));
    }

    /**
     * @return array<string, UnionModel>
     */
    public function unions(): array
    {
        return $this->unions;
    }

    public function union(string $name): ?UnionModel
    {
        return $this->unions[$name] ?? null;
    }

    /**
     * @return array<string, string>
     */
    public function constants(string $type): array
    {
        return $this->constants[$type] ?? [];
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function allConstants(): array
    {
        return $this->constants;
    }

    /**
     * @return list<string>
     */
    public function interfaces(string $type): array
    {
        return $this->interfaces[$type] ?? [];
    }

    /**
     * Fields of a type that are serialized, i.e. without constant discriminators.
     *
     * @return list<FieldSpec>
     */
    public function fields(TypeSpec $type): array
    {
        $constants = $this->constants($type->name);

        return array_values(array_filter(
            $type->fields,
            static fn(FieldSpec $field): bool => !isset($constants[$field->name]),
        ));
    }

    /**
     * Required fields first (keeping the specification order), so optional ones can default to null.
     *
     * @param list<FieldSpec> $fields
     *
     * @return list<FieldSpec>
     */
    public function constructorOrder(array $fields): array
    {
        return [
            ...array_values(array_filter($fields, static fn(FieldSpec $field): bool => $field->required)),
            ...array_values(array_filter($fields, static fn(FieldSpec $field): bool => !$field->required)),
        ];
    }

    /**
     * A String field documented as accepting "attach://<file_attach_name>" also accepts an uploaded file.
     */
    public function acceptsUpload(FieldSpec $field): bool
    {
        return $field->types === ['String'] && str_contains($field->description, 'attach://');
    }

    public function isFallback(string $name): bool
    {
        return isset($this->fallbackNames[$name]);
    }

    /**
     * @return list<MethodSpec>
     */
    public function methods(): array
    {
        return array_values($this->spec->methods);
    }

    private function collectConstants(): void
    {
        foreach ($this->spec->types as $type) {
            foreach ($type->fields as $field) {
                if (in_array($field->name, self::DISCRIMINATOR_FIELDS, true)
                    && $field->required
                    && $field->types === ['String']
                    && preg_match(self::CONSTANT_PATTERN, $field->description, $matches) === 1
                ) {
                    $this->constants[$type->name][$field->name] = $matches[1];
                }
            }
        }
    }

    private function collectUnions(): void
    {
        foreach ($this->spec->types as $type) {
            if (!$type->isUnion()) {
                continue;
            }

            $members = [];
            $alternatives = [];

            foreach ($type->subtypes as $subtype) {
                if (isset($this->spec->types[$subtype])) {
                    $members[] = $subtype;
                    $this->interfaces[$subtype][] = $type->name;
                } else {
                    $alternatives[] = $subtype;
                }
            }

            $this->unions[$type->name] = $this->createUnion($type, $members, $alternatives);
        }
    }

    /**
     * @param list<string> $members
     * @param list<string> $alternatives
     */
    private function createUnion(TypeSpec $type, array $members, array $alternatives): UnionModel
    {
        $special = self::SPECIAL_UNIONS[$type->name] ?? null;

        if ($special !== null) {
            return new UnionModel($type, $members, $alternatives, $special['discriminator'], $special['variants'], $special['default'], null);
        }

        $discriminator = $this->findDiscriminator($members);

        if ($discriminator === null) {
            return new UnionModel($type, $members, $alternatives, null, [], null, null);
        }

        $variants = [];

        foreach ($members as $member) {
            $variants[$this->constants[$member][$discriminator] ?? ''] = $member;
        }

        $fallback = 'Unknown' . $type->name;

        if (isset($this->spec->types[$fallback])) {
            throw new InvalidArgumentException(sprintf('Type %s clashes with the generated fallback type.', $fallback));
        }

        $this->fallbackNames[$fallback] = true;

        return new UnionModel($type, $members, $alternatives, $discriminator, $variants, null, $fallback);
    }

    /**
     * A field is a discriminator when every member has a distinct constant value for it.
     *
     * @param list<string> $members
     */
    private function findDiscriminator(array $members): ?string
    {
        foreach (self::DISCRIMINATOR_FIELDS as $field) {
            $values = [];

            foreach ($members as $member) {
                $value = $this->constants[$member][$field] ?? null;

                if ($value === null) {
                    continue 2;
                }

                $values[] = $value;
            }

            if ($values !== [] && count(array_unique($values)) === count($values)) {
                return $field;
            }
        }

        return null;
    }
}
