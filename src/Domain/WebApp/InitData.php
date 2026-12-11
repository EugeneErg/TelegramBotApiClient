<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\WebApp;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\JoinRequestQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\WebAppQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

/**
 * Mini App launch data (Telegram.WebApp.initData) whose signature has been checked.
 */
final readonly class InitData
{
    /**
     * @param ?WebAppQueryId $queryId to send a message on behalf of the user with Bot::answerWebAppQuery()
     * @param ?JoinRequestQueryId $joinRequestQueryId the Mini App was opened for a join request: decide it with Bot::decideJoinRequest()
     * @param ?WebAppUser $receiver the chat partner, for Mini Apps opened from the attachment menu in a private chat
     * @param ?WebAppChatType $chatType null if absent or of a kind this version does not know (see $fields)
     * @param ?Duration $canSendAfter when a message can be sent through answerWebAppQuery(), counted from the launch
     * @param array<string, string> $fields every received field as is, including those this model does not know yet
     */
    public function __construct(
        public DateTimeImmutable $authenticatedAt,
        public ?WebAppQueryId $queryId = null,
        public ?JoinRequestQueryId $joinRequestQueryId = null,
        public ?WebAppUser $user = null,
        public ?WebAppUser $receiver = null,
        public ?WebAppChat $chat = null,
        public ?WebAppChatType $chatType = null,
        public ?string $chatInstance = null,
        public ?string $startParam = null,
        public ?Duration $canSendAfter = null,
        public array $fields = [],
    ) {
        Elements::check($fields, 'Init data fields', 'string');
    }
}
