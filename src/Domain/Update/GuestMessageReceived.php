<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Message\Message;

/**
 * The bot was summoned as a guest into a chat it is not a member of. Answer with
 * Bot::answerGuestQuery($message, $result): ordinary replies cannot reach that chat.
 * Deliberately not a MessageEvent, so that generic message handlers do not reply to it.
 */
final readonly class GuestMessageReceived implements UpdateEvent
{
    public function __construct(public Message $message) {}
}
