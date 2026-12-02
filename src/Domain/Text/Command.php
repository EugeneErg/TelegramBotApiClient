<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Text;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use InvalidArgumentException;

/**
 * A bot command at the start of a message: "/start@my_bot ref-42" is the command "start"
 * addressed to @my_bot with the arguments "ref-42".
 */
final readonly class Command
{
    private const PATTERN = '~^/([A-Za-z0-9_]{1,32})(?:@([A-Za-z][A-Za-z0-9_]{3,31}))?$~D';

    /**
     * @param string $name command name without the slash, e.g. "start"
     * @param string $arguments the rest of the text after the command, trimmed
     * @param ?ChatUsername $addressee the bot the command is addressed to, if specified ("/start@my_bot")
     */
    public function __construct(
        public string $name,
        public string $arguments = '',
        public ?ChatUsername $addressee = null,
    ) {
        if (preg_match('/^[A-Za-z0-9_]{1,32}$/D', $name) !== 1) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid bot command name.', $name));
        }
    }

    public static function parse(string $command, string $arguments = ''): ?self
    {
        if (preg_match(self::PATTERN, $command, $matches) !== 1) {
            return null;
        }

        return new self($matches[1], $arguments, isset($matches[2]) ? new ChatUsername($matches[2]) : null);
    }

    /**
     * Compares the name case-insensitively, as Telegram clients do; accepts "start" and "/start".
     */
    public function is(string $name): bool
    {
        return strcasecmp($this->name, ltrim($name, '/')) === 0;
    }

    /**
     * Whether the command is meant for the given bot: not addressed to anyone, or to this bot.
     */
    public function isFor(ChatUsername $bot): bool
    {
        return $this->addressee === null || $this->addressee->equals($bot);
    }
}
