<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Callback;

use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MaybeInaccessibleMessage;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A button of an inline keyboard was pressed. Must be answered, even without a notification.
 */
final readonly class CallbackQuery
{
    /**
     * @param MaybeInaccessibleMessage|InlineMessageId $origin the message with the button,
     *                                                         or the identifier of a message sent in inline mode
     * @param string $chatInstance identifies the chat with the message; useful for high scores in games
     */
    public function __construct(
        public CallbackQueryId $id,
        public User $from,
        public MaybeInaccessibleMessage|InlineMessageId $origin,
        public string $chatInstance,
        public ?CallbackPayload $payload,
    ) {}

    /**
     * The message with the pressed button, as editText() and editKeyboard() take it.
     */
    public function message(): ChatMessage|InlineMessageId
    {
        return $this->origin instanceof InlineMessageId ? $this->origin : $this->origin->reference();
    }

    public function data(): ?CallbackData
    {
        return $this->payload instanceof CallbackData ? $this->payload : null;
    }
}
