<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use InvalidArgumentException;

/**
 * Address of an ephemeral message for editing and deleting: the chat, the user who sees it and its id.
 */
final readonly class EphemeralMessage
{
    public function __construct(
        public ChatReference $chat,
        public UserId $receiver,
        public EphemeralMessageId $id,
    ) {}

    /**
     * The ephemeral message the bot sent to $receiver (Telegram does not return the receiver).
     */
    public static function of(Message $message, User|UserId|int $receiver): self
    {
        if ($message->ephemeralId === null) {
            throw new InvalidArgumentException('The message is not ephemeral.');
        }

        return new self($message->chat->id, match (true) {
            $receiver instanceof User => $receiver->id,
            is_int($receiver) => new UserId($receiver),
            default => $receiver,
        }, $message->ephemeralId);
    }
}
