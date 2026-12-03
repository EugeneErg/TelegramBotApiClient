<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\DirectMessages;

use EugeneErg\TelegramBotApiClient\Domain\Shared\IntIdentifier;

/**
 * A conversation with one user inside a channel's direct messages chat.
 */
final readonly class DirectMessagesTopicId extends IntIdentifier {}
