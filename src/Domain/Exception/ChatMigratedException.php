<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Exception;

use LogicException;

/**
 * The group has been migrated to a supergroup; repeat the request with {@see getMigrateToChatId()}.
 */
final class ChatMigratedException extends ApiException
{
    public function getMigrateToChatId(): int
    {
        return $this->getParameters()->migrateToChatId
            ?? throw new LogicException('Response parameters do not contain migrate_to_chat_id.');
    }
}
