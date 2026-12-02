<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\JoinRequest;

/**
 * A user asks to join a chat where the bot can invite users.
 */
final readonly class JoinRequestReceived implements UpdateEvent
{
    public function __construct(public JoinRequest $request) {}
}
