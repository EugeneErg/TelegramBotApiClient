<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

/**
 * Media attached to something other than a message: a poll description, a quiz explanation, a poll option.
 *
 * {@see Photo}, {@see Video}, {@see Animation}, {@see Audio}, {@see Document}, {@see Sticker},
 * {@see Location}, {@see Venue}, {@see Link}; kinds not covered yet arrive as {@see UnsupportedContent}.
 *
 * @phpstan-sealed Animation|Audio|Document|Link|LivePhoto|Location|Photo|Sticker|UnsupportedContent|Venue|Video
 */
interface Media {}
