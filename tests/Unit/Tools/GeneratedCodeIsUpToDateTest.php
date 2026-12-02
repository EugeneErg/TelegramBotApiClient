<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Tools;

use EugeneErg\TelegramBotApiClient\Tools\Generator\Generator;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\ApiSpec;
use PHPUnit\Framework\TestCase;

/**
 * Fails when the committed code differs from what the generator produces
 * from tools/spec/api.json: run "composer generate" after changing either.
 */
final class GeneratedCodeIsUpToDateTest extends TestCase
{
    public function testCommittedCodeMatchesSpecification(): void
    {
        $root = dirname(__DIR__, 3);
        $json = file_get_contents($root . '/tools/spec/api.json');
        self::assertIsString($json);

        $files = (new Generator(ApiSpec::fromJson($json)))->render();
        $stale = [];

        foreach ($files as $path => $contents) {
            if (@file_get_contents($root . '/src/' . $path) !== $contents) {
                $stale[] = $path;
            }
        }

        foreach ([Generator::TYPE_DIRECTORY, Generator::METHOD_DIRECTORY] as $directory) {
            $paths = glob($root . '/src/' . $directory . '/*.php');

            foreach ($paths === false ? [] : $paths as $path) {
                $relative = $directory . '/' . basename($path);

                if (!isset($files[$relative]) && Generator::isGenerated($path)) {
                    $stale[] = $relative . ' (obsolete)';
                }
            }
        }

        self::assertSame([], $stale, 'Generated code is out of date, run "composer generate".');
        self::assertGreaterThan(600, count($files));
    }
}
