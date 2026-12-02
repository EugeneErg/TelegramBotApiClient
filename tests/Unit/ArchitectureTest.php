<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Dependency rule of the layered architecture: Domain <- Application <- Infrastructure.
 */
final class ArchitectureTest extends TestCase
{
    private const ROOT = 'EugeneErg\TelegramBotApiClient\\';

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function layers(): iterable
    {
        yield 'Domain depends on nothing else' => ['Domain', ['Application', 'Infrastructure']];
        yield 'Application does not depend on Infrastructure' => ['Application', ['Infrastructure']];
    }

    /**
     * @param list<string> $forbidden
     */
    #[DataProvider('layers')]
    public function testLayerDependencies(string $layer, array $forbidden): void
    {
        $violations = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2) . '/src/' . $layer));

        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $contents = (string) file_get_contents($file->getPathname());

            foreach ($forbidden as $target) {
                if (str_contains($contents, self::ROOT . $target . '\\')) {
                    $violations[] = $file->getFilename() . ' -> ' . $target;
                }
            }
        }

        self::assertSame([], $violations);
    }
}
