<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Poll;

use EugeneErg\TelegramBotApiClient\Domain\Shared\StringIdentifier;

/**
 * Identifier of a poll option that stays the same when other options are added or deleted.
 */
final readonly class PollOptionId extends StringIdentifier {}
