<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Business\DeletedBusinessMessages;

/**
 * Messages were deleted from a chat of a connected business account.
 */
final readonly class BusinessMessagesDeleted implements UpdateEvent
{
    public function __construct(public DeletedBusinessMessages $deleted) {}
}
