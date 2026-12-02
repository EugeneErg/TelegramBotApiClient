<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Serialization;

use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawApi;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\UnknownVariantInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\FieldDefinition;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Schema;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\ListType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\NamedType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\TypeRef;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\UnionType;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

/**
 * Cross-checks the generated schema against the generated classes, so that hydration
 * and normalization can never refer to a missing class, property or constructor argument.
 */
final class GeneratedSchemaTest extends TestCase
{
    private const METHOD_NAMESPACE = 'EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\\';

    private Schema $schema;

    protected function setUp(): void
    {
        $this->schema = Schema::bundled();
    }

    public function testCoversWholeApi(): void
    {
        self::assertGreaterThan(400, count($this->schema->typeNames()) + count($this->schema->unionNames()));
        self::assertGreaterThan(190, count($this->schema->methodNames()));
    }

    public function testEveryObjectTypeMatchesItsClass(): void
    {
        foreach ($this->schema->typeNames() as $name) {
            $class = $this->schema->classOf($name);
            self::assertTrue(class_exists($class), $class . ' does not exist');
            $this->assertConstructorMatches(new ReflectionClass($class), $this->schema->fields($name));

            foreach ($this->schema->constants($name) as $field => $value) {
                self::assertSame($value, (new ReflectionClass($class))->getConstant(strtoupper($field)), $class);
            }
        }
    }

    public function testEveryUnionVariantImplementsTheInterface(): void
    {
        foreach ($this->schema->unionNames() as $name) {
            $union = $this->schema->union($name);
            self::assertNotNull($union);
            $interface = $this->schema->classOf($name);
            self::assertTrue(interface_exists($interface), $interface . ' does not exist');

            foreach ($union->variants as $value => $variant) {
                self::assertTrue(is_subclass_of($this->schema->classOf($variant), $interface), $variant . ' must implement ' . $name);
                $constant = $this->schema->constants($variant)[$union->discriminator] ?? null;

                if ($constant !== null) {
                    self::assertSame((string) $value, $constant, $variant . ' discriminator');
                }
            }

            if ($union->fallback !== null) {
                $fallback = $this->schema->classOf($union->fallback);
                self::assertTrue(is_subclass_of($fallback, $interface), $fallback);
                self::assertTrue(is_subclass_of($fallback, UnknownVariantInterface::class), $fallback);
            }

            foreach ($union->alternatives as $alternative) {
                $this->assertTypeResolvable($alternative, $name);
            }
        }
    }

    public function testEveryMethodMatchesItsClassAndFacade(): void
    {
        $facade = new ReflectionClass(RawApi::class);

        foreach ($this->schema->methodNames() as $name) {
            $class = self::METHOD_NAMESPACE . ucfirst($name);
            self::assertTrue(class_exists($class), $class . ' does not exist');
            self::assertTrue(is_subclass_of($class, MethodInterface::class), $class);
            self::assertSame($name, (new ReflectionMethod($class, 'getName'))->invoke(null));
            $this->assertConstructorMatches(new ReflectionClass($class), $this->schema->methodParameters($name));

            $result = $this->schema->methodResult($name);
            self::assertNotNull($result);
            $this->assertTypeResolvable($result, $name);

            self::assertTrue($facade->hasMethod($name), 'RawApi::' . $name . '() is missing');
            self::assertCount(
                count($this->schema->methodParameters($name)),
                $facade->getMethod($name)->getParameters(),
                'RawApi::' . $name . '() parameters',
            );
        }
    }

    public function testEveryReferencedTypeIsKnown(): void
    {
        foreach ($this->schema->typeNames() as $name) {
            foreach ($this->schema->fields($name) as $field) {
                $this->assertTypeResolvable($field->type, $name . '.' . $field->wireName);
            }
        }

        foreach ($this->schema->methodNames() as $name) {
            foreach ($this->schema->methodParameters($name) as $parameter) {
                $this->assertTypeResolvable($parameter->type, $name . '.' . $parameter->wireName);
            }
        }
    }

    /**
     * @param ReflectionClass<object> $class
     * @param list<FieldDefinition> $fields
     */
    private function assertConstructorMatches(ReflectionClass $class, array $fields): void
    {
        $parameters = [];

        foreach ($class->getConstructor()?->getParameters() ?? [] as $parameter) {
            $parameters[$parameter->getName()] = $parameter;
        }

        self::assertCount(count($fields), $parameters, $class->getName() . ' constructor arity');

        foreach ($fields as $field) {
            $parameter = $parameters[$field->property] ?? null;
            self::assertNotNull($parameter, $class->getName() . '::$' . $field->property . ' is missing');
            self::assertSame($field->required, !$parameter->isOptional(), $class->getName() . '::$' . $field->property . ' optionality');
            self::assertTrue($class->hasProperty($field->property), $class->getName() . '::$' . $field->property . ' property');
        }
    }

    private function assertTypeResolvable(TypeRef $type, string $context): void
    {
        if ($type instanceof ListType) {
            $this->assertTypeResolvable($type->itemType, $context);
        } elseif ($type instanceof UnionType) {
            foreach ($type->types as $member) {
                $this->assertTypeResolvable($member, $context);
            }
        } elseif ($type instanceof NamedType) {
            $class = $this->schema->classOf($type->name);
            self::assertTrue(class_exists($class) || interface_exists($class), $type->name . ' used by ' . $context . ' does not exist');
        } else {
            self::assertNotSame('', $type->describe());
        }
    }
}
