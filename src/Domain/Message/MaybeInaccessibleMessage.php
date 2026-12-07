<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;

/**
 * A message the bot may no longer be able to see: {@see Message} or {@see InaccessibleMessage}.
 *
 * @phpstan-sealed InaccessibleMessage|Message
 */
interface MaybeInaccessibleMessage
{
    public function chat(): Chat;

    public function id(): MessageId;

    public function reference(): ChatMessage;
}
