<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Message\MaybeInaccessibleMessage;

/**
 * A message was pinned. The pinned message does not contain a further reply.
 */
final readonly class MessagePinned implements ServiceEvent
{
    public function __construct(public MaybeInaccessibleMessage $message) {}
}
