<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Invite;

use EugeneErg\TelegramBotApiClient\Domain\Shared\StringIdentifier;

/**
 * A join request handed to the bot for a decision; answer it within 10 seconds.
 */
final readonly class JoinRequestQueryId extends StringIdentifier {}
