<?php

declare(strict_types=1);

/*
 * Regenerates Bot API types, methods, the Bot facade and the serialization schema.
 *
 * Usage:
 *   php tools/generate.php            generate from tools/spec/api.json
 *   php tools/generate.php --update   download the latest specification first
 *
 * Run "composer generate" to also apply the code style afterwards.
 */

use EugeneErg\TelegramBotApiClient\Tools\Generator\Generator;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\ApiSpec;

require dirname(__DIR__) . '/vendor/autoload.php';

const SPEC_URL = 'https://raw.githubusercontent.com/PaulSonOfLars/telegram-bot-api-spec/main/api.json';
const SPEC_PATH = __DIR__ . '/spec/api.json';

$arguments = array_slice($argv, 1);

if (in_array('--update', $arguments, true)) {
    $json = file_get_contents(SPEC_URL);

    if ($json === false) {
        fwrite(STDERR, "Unable to download the specification.\n");

        exit(1);
    }

    file_put_contents(SPEC_PATH, $json);
}

$json = file_get_contents(SPEC_PATH);

if ($json === false) {
    fwrite(STDERR, "Unable to read the specification.\n");

    exit(1);
}

$spec = ApiSpec::fromJson($json);
$result = (new Generator($spec))->write(dirname(__DIR__) . '/src');

fwrite(STDOUT, sprintf(
    "%s (%s): %d types, %d methods; %d files written, %d stale files removed.\n",
    $spec->version,
    $spec->releaseDate,
    count($spec->types),
    count($spec->methods),
    $result['written'],
    $result['removed'],
));
