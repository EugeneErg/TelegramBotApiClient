<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Bot;

use InvalidArgumentException;

/**
 * A command in the bot's menu, e.g. new BotCommand('start', 'Start the bot').
 */
final readonly class BotCommand
{
    /**
     * @param string $name without the slash; 1-32 characters: lowercase English letters, digits and underscores
     * @param string $description 1-256 characters
     * @param bool $ephemeral the command sends a message that only the sender and the bot see
     */
    public function __construct(
        public string $name,
        public string $description,
        public bool $ephemeral = false,
    ) {
        if (preg_match('/^[a-z0-9_]{1,32}$/D', $name) !== 1) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid command: use 1-32 lowercase letters, digits and underscores.', $name));
        }

        if ($description === '' || mb_strlen($description) > 256) {
            throw new InvalidArgumentException('Command description must be 1-256 characters.');
        }
    }
}
