<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use LogicException;

/**
 * @internal
 */
final readonly class UserMapper
{
    public function chat(ChatReference $chat): int|string
    {
        return match (true) {
            $chat instanceof ChatId => $chat->value,
            $chat instanceof ChatUsername => $chat->withAt(),
            default => throw new LogicException(sprintf('Unsupported chat reference %s.', $chat::class)),
        };
    }

    public function user(User $user): W\User
    {
        return new W\User(
            $user->id->value,
            $user->isBot,
            $user->firstName,
            $user->lastName,
            $user->username?->value,
            $user->languageCode,
            Flag::orNull($user->isPremium),
            Flag::orNull($user->addedToAttachmentMenu),
        );
    }
}
