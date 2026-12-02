<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Exception;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use LogicException;

/**
 * The group has been migrated to a supergroup; repeat the request with {@see getMigrateToChatId()}.
 */
final class ChatMigratedException extends ApiException
{
    public function getMigrateToChatId(): ChatId
    {
        return new ChatId($this->migrateToChatIdValue() ?? throw new LogicException('migrate_to_chat_id is missing.'));
    }
}
