<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral;

use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackQuery;
use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackQueryId;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;

/**
 * Send a message that only one user sees:
 *
 *     $options = (new SendOptions())->ephemeral(Ephemeral::for($user));        // in a chat with others
 *     $options = (new SendOptions())->ephemeral(Ephemeral::answering($query)); // to whoever pressed the button
 *
 * Delivery is not guaranteed, especially to users who are offline.
 */
final readonly class Ephemeral
{
    private function __construct(
        public ?UserId $receiver,
        public ?CallbackQueryId $callbackQuery,
        public bool $replaceCallbackMessage,
    ) {}

    /**
     * Only $user sees the message.
     */
    public static function for(User|UserId|int $user): self
    {
        return new self(self::userId($user), null, false);
    }

    /**
     * A reply to a button press that only the user who pressed it sees; still answer the query with Bot::answerCallback().
     *
     * @param bool $replaceMessage show the reply in place of the message with the button
     *                             (not for buttons of ephemeral messages: edit those instead)
     */
    public static function answering(CallbackQuery|CallbackQueryId $query, bool $replaceMessage = false): self
    {
        return new self(null, $query instanceof CallbackQuery ? $query->id : $query, $replaceMessage);
    }

    private static function userId(User|UserId|int $user): UserId
    {
        return match (true) {
            $user instanceof User => $user->id,
            is_int($user) => new UserId($user),
            default => $user,
        };
    }
}
