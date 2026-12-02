<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Bot;

/**
 * @internal see {@see CommandScope}
 */
enum CommandScopeKind
{
    case Default;
    case AllPrivateChats;
    case AllGroupChats;
    case AllChatAdministrators;
    case Chat;
    case ChatAdministrators;
    case ChatMember;
}
