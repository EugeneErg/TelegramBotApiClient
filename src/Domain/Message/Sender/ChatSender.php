<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Sender;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;

/**
 * The message was sent on behalf of a chat: a channel, a linked channel post,
 * or an anonymous group administrator (then the chat is the group itself).
 */
final readonly class ChatSender implements Sender
{
    /**
     * @param ?int $boostCount boosts added by the user, for messages in supergroups with boosts
     */
    public function __construct(
        public Chat $chat,
        public ?string $authorSignature = null,
        public ?int $boostCount = null,
    ) {}
}
