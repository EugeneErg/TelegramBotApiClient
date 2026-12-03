<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply;

use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ButtonStyle;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use InvalidArgumentException;

/**
 * Asks the user to create a bot that this bot will manage; the bot arrives as a
 * {@see \EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service\ManagedBotCreated} message and a ManagedBotChanged update.
 * Needs bot management enabled in @BotFather.
 */
final readonly class RequestManagedBotButton extends KeyboardButton
{
    /**
     * @param int $requestId identifies the button in the reply; signed 32-bit, unique within the message
     * @param ?string $suggestedUsername without "@", ending with "bot" (Premium users may also use agent, ai, app, game)
     */
    public function __construct(
        string $text,
        public int $requestId,
        public ?string $suggestedName = null,
        public ?string $suggestedUsername = null,
        ?CustomEmojiId $icon = null,
        ?ButtonStyle $style = null,
    ) {
        RequestId::check($requestId);

        if ($suggestedUsername !== null && preg_match('/^[A-Za-z][A-Za-z0-9_]{3,31}$/D', $suggestedUsername) !== 1) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid bot username: 4-32 letters, digits and underscores, starting with a letter, without "@".', $suggestedUsername));
        }

        parent::__construct($text, $icon, $style);
    }
}
