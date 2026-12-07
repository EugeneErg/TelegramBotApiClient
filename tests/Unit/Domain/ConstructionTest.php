<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use EugeneErg\TelegramBotApiClient\Tests\Double\DomainBuilder;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionNamedType;
use SplFileInfo;
use stdClass;

/**
 * Every public domain object is whole once created, and its lists take only what they are lists of.
 */
final class ConstructionTest extends TestCase
{
    /**
     * Lists that carry raw data as it came, so anything goes.
     */
    private const RAW = [
        'Keyboard\\Inline\\UnsupportedButton::__construct $data',
        'Message\\Content\\UnsupportedContent::__construct $data',
        'Message\\Forward\\UnknownOrigin::__construct $data',
        'Message\\Rich\\Block\\UnsupportedBlock::__construct $data',
        'Message\\Rich\\Text\\UnsupportedRichText::__construct $data',
        'Text\\Entity\\UnknownEntity::__construct $data',
        'Update\\UnsupportedUpdate::__construct $data',
        'Widget\\UnsupportedWidgetQueryKind::__construct $data',
    ];

    /**
     * @return iterable<string, array{class-string}>
     */
    public static function classes(): iterable
    {
        $root = dirname(__DIR__, 3) . '/src/Domain/';

        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root)) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $class = 'EugeneErg\\TelegramBotApiClient\\Domain\\' . str_replace('/', '\\', substr($file->getPathname(), strlen($root), -4));
            $creation = DomainBuilder::creation($class);

            if ($creation !== null && class_exists($class) && !(new ReflectionClass($class))->isAbstract()) {
                yield substr($class, strlen('EugeneErg\\TelegramBotApiClient\\Domain\\')) => [$class];
            }
        }
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('classes')]
    public function testEveryPropertyIsSet(string $class): void
    {
        $object = (new DomainBuilder())->build($class);
        $unset = [];

        foreach ((new ReflectionClass($object))->getProperties() as $property) {
            if (!$property->isStatic() && !$property->isInitialized($object)) {
                $unset[] = $property->getName();
            }
        }

        self::assertSame([], $unset);
    }

    public function testListsRefuseWhatTheyAreNotListsOf(): void
    {
        $accepting = [];

        foreach (self::classes() as [$class]) {
            $creation = DomainBuilder::creation($class);

            if ($creation === null) {
                continue;
            }

            foreach ($creation->getParameters() as $parameter) {
                $type = $parameter->getType();

                if (!$type instanceof ReflectionNamedType || $type->getName() !== 'array' || $parameter->isVariadic()) {
                    continue;
                }

                try {
                    (new DomainBuilder())->build($class, [$parameter->getName() => [new stdClass()]]);
                } catch (InvalidArgumentException $exception) {
                    if (str_contains($exception->getMessage(), 'element [0] must be')) {
                        continue;
                    }
                }

                $accepting[] = sprintf('%s::%s $%s', substr($class, strlen('EugeneErg\\TelegramBotApiClient\\Domain\\')), $creation->getName(), $parameter->getName());
            }
        }

        sort($accepting);

        self::assertSame(self::RAW, $accepting);
    }
}
