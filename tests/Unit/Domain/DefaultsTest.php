<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RequestUsersButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Heading;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\TableCell;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarBalance;
use EugeneErg\TelegramBotApiClient\Domain\Poll\Poll;
use EugeneErg\TelegramBotApiClient\Tests\Double\DomainBuilder;
use EugeneErg\TelegramBotApiClient\Tests\Double\TrueByDefault;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionProperty;
use SplFileInfo;

/**
 * An object built only from its required values has every flag off, but those listed in TrueByDefault:
 * a flag left out means "no". The expectation is fixed in the list, not read back from the code.
 * Covers each public domain class whose constructor or factory takes boolean flags.
 */
final class DefaultsTest extends TestCase
{
    /**
     * @return iterable<string, array{class-string, array<string, bool>}>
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
                if ($parameter->isDefaultValueAvailable() && is_bool($parameter->getDefaultValue()) && property_exists($class, $parameter->getName())) {
                    $key = sprintf('%s::%s $%s', substr($creation->getDeclaringClass()->getName(), strlen('EugeneErg\\TelegramBotApiClient\\')), $creation->getName(), $parameter->getName());
                    $flags[$parameter->getName()] = in_array($key, TrueByDefault::FLAGS, true);
                }
            }

            if ($flags !== []) {
                yield substr($class, strlen('EugeneErg\\TelegramBotApiClient\\Domain\\')) => [$class, $flags];
            }
        }
    }

    /**
     * @param class-string $class
     * @param array<string, bool> $flags expected value of each flag left out
     */
    #[DataProvider('classes')]
    public function testFlagsAreOffUnlessGiven(string $class, array $flags): void
    {
        $object = (new DomainBuilder())->build($class);

        foreach ($flags as $flag => $expected) {
            self::assertSame($expected, (new ReflectionProperty($object, $flag))->getValue($object), $flag);
        }
    }

    /**
     * @return iterable<string, array{class-string, string, int}>
     */
    public static function counts(): iterable
    {
        yield 'a heading is top-level' => [Heading::class, 'level', 1];
        yield 'a cell spans one column' => [TableCell::class, 'colspan', 1];
        yield 'a cell spans one row' => [TableCell::class, 'rowspan', 1];
        yield 'a users button asks for one user' => [RequestUsersButton::class, 'maxQuantity', 1];
        yield 'a balance is whole stars' => [StarBalance::class, 'nanostars', 0];
        yield 'a poll has no voters yet' => [Poll::class, 'totalVoterCount', 0];
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('counts')]
    public function testCountsLeftOutMeanTheObviousOne(string $class, string $property, int $expected): void
    {
        $object = (new DomainBuilder())->build($class);

        self::assertSame($expected, (new ReflectionProperty($object, $property))->getValue($object));
    }
}
