<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Invite;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A user asks to join the chat; answer with $bot->chat($chat)->approveJoinRequest() or declineJoinRequest().
 * A request with a $query is assigned to the bot to process: within 10 seconds call
 * Bot::decideJoinRequest() or Bot::showJoinRequestWebApp().
 */
final readonly class JoinRequest
{
    /**
     * @param ChatId $userChat the private chat with the user; the bot may write there for 5 minutes
     *                         or until the request is processed
     */
    public function __construct(
        public Chat $chat,
        public User $from,
        public ChatId $userChat,
        public DateTimeImmutable $at,
        public ?string $bio = null,
        public ?InviteLink $inviteLink = null,
        public ?JoinRequestQueryId $query = null,
    ) {}
}
