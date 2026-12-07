<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use EugeneErg\TelegramBotApiClient\Tests\Double\DomainBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionProperty;
use SplFileInfo;

/**
 * An object built only from its required values has every flag off: a flag left out means "no".
 * Covers each public domain class whose constructor or factory takes boolean flags.
 */
final class DefaultsTest extends TestCase
{
    /**
     * @return iterable<string, array{class-string, list<string>}>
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

            if (!class_exists($class)) {
                continue;
            }

            $creation = DomainBuilder::creation($class);

            if ($creation === null || str_contains((string) $creation->getDeclaringClass()->getDocComment(), '@internal')) {
                continue;
            }

            $flags = [];

            foreach ($creation->getParameters() as $parameter) {
                if ($parameter->isDefaultValueAvailable() && $parameter->getDefaultValue() === false && property_exists($class, $parameter->getName())) {
                    $flags[] = $parameter->getName();
                }
            }

            if ($flags !== []) {
                yield substr($class, strlen('EugeneErg\\TelegramBotApiClient\\Domain\\')) => [$class, $flags];
            }
        }
    }

    /**
     * @param class-string $class
     * @param list<string> $flags
     */
    #[DataProvider('classes')]
    public function testFlagsAreOffUnlessGiven(string $class, array $flags): void
    {
        $object = (new DomainBuilder())->build($class);

        foreach ($flags as $flag) {
            self::assertFalse((new ReflectionProperty($object, $flag))->getValue($object), $flag);
        }
    }
}
