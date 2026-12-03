<?php

declare(strict_types=1);

/*
 * Compares the coverage registry with tools/spec/api.json and prints what is missing as Markdown.
 *
 * Usage:
 *   php tools/coverage-report.php            print the report
 *   php tools/coverage-report.php --strict   also exit with 1 when something is missing
 */

use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Coverage;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Coverage\CoverageReport;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\ApiSpec;

require dirname(__DIR__) . '/vendor/autoload.php';

$json = file_get_contents(__DIR__ . '/spec/api.json');

if ($json === false) {
    fwrite(STDERR, "Unable to read the specification.\n");

    exit(2);
}

$report = CoverageReport::compare(ApiSpec::fromJson($json), Coverage::TYPES, Coverage::METHODS);
fwrite(STDOUT, $report->toMarkdown());

exit(in_array('--strict', array_slice($argv, 1), true) && !$report->isComplete() ? 1 : 0);
