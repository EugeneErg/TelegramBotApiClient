<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Channel;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Group;
use EugeneErg\TelegramBotApiClient\Domain\Chat\PrivateChat;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Supergroup;
use EugeneErg\TelegramBotApiClient\Domain\User\BotCapabilities;
use EugeneErg\TelegramBotApiClient\Domain\User\BotProfile;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use InvalidArgumentException;

/**
 * Users, chats and the bot profile.
 *
 * @internal
 */
final readonly class UserMapper
{
    public function user(W\User $user): User
    {
        return new User(
            new UserId($user->id),
            $user->firstName,
            $user->isBot,
            $user->lastName,
            self::username($user->username),
            $user->languageCode,
            $user->isPremium ?? false,
            $user->addedToAttachmentMenu ?? false,
        );
    }

    public function chat(W\Chat $chat): Chat
    {
        $id = new ChatId($chat->id);
        $username = self::username($chat->username);

        return match ($chat->type) {
            'private' => new PrivateChat($id, $chat->firstName ?? '', $chat->lastName, $username),
            'group' => new Group($id, $chat->title ?? ''),
            'supergroup' => new Supergroup($id, $chat->title ?? '', $username, $chat->isForum ?? false, $chat->isDirectMessages ?? false),
            'channel' => new Channel($id, $chat->title ?? '', $username),
            default => throw MappingException::because(sprintf('Unknown chat type "%s".', $chat->type)),
        };
    }

    public function botProfile(W\BotFullInfo $bot): BotProfile
    {
        return new BotProfile(
            new UserId($bot->id),
            $bot->firstName,
            self::username($bot->username),
            new BotCapabilities(
                canJoinGroups: $bot->canJoinGroups,
                canReadAllGroupMessages: $bot->canReadAllGroupMessages,
                supportsInlineQueries: $bot->supportsInlineQueries,
                needsInlineQueryLocation: $bot->needsInlineQueryLocation,
                supportsGuestQueries: $bot->supportsGuestQueries,
                supportsJoinRequestQueries: $bot->supportsJoinRequestQueries,
                canConnectToBusiness: $bot->canConnectToBusiness,
                hasMainWebApp: $bot->hasMainWebApp,
                hasTopicsEnabled: $bot->hasTopicsEnabled,
                allowsUsersToCreateTopics: $bot->allowsUsersToCreateTopics,
                hasTopicSidebar: $bot->hasTopicSidebar,
                canManageBots: $bot->canManageBots,
            ),
            array_values(array_filter(array_map(self::username(...), $bot->activeUsernames ?? []))),
            $bot->inlineQueryPlaceholder,
        );
    }

    public static function date(int $timestamp): DateTimeImmutable
    {
        return new DateTimeImmutable('@' . $timestamp);
    }

    public static function username(?string $username): ?ChatUsername
    {
        if ($username === null) {
            return null;
        }

        try {
            return new ChatUsername($username);
        } catch (InvalidArgumentException $exception) {
            throw MappingException::because(sprintf('Invalid username "%s".', $username), $exception);
        }
    }
}
