<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Business;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

final readonly class DeletedBusinessMessages
{
    /**
     * @param non-empty-list<MessageId> $messages
     */
    public function __construct(
        public BusinessConnectionId $connection,
        public Chat $chat,
        public array $messages,
    ) {
        Elements::check($messages, 'Deleted business messages messages', MessageId::class);
    }
}
