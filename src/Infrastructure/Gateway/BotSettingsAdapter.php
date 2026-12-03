<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use EugeneErg\TelegramBotApiClient\Application\Port\BotSettingsGateway;
use EugeneErg\TelegramBotApiClient\Domain\Bot;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdministratorRights;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\Flag;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use InvalidArgumentException;
use LogicException;

/**
 * @internal
 */
final readonly class BotSettingsAdapter implements BotSettingsGateway
{
    public function __construct(
        private RawClientInterface $client,
        private Outbound\ChatMapper $chats,
        private Outbound\UserMapper $users,
        private Outbound\FileMapper $files,
    ) {}

    public function setCommands(array $commands, Bot\CommandScope $scope, ?string $language): void
    {
        $this->client->call(new M\SetMyCommands(
            array_map(static fn(Bot\BotCommand $command): W\BotCommand => new W\BotCommand($command->name, $command->description, Flag::orNull($command->ephemeral)), $commands),
            $this->scope($scope),
            $language,
        ));
    }

    public function commands(Bot\CommandScope $scope, ?string $language): array
    {
        try {
            return array_map(
                static fn(W\BotCommand $command): Bot\BotCommand => new Bot\BotCommand($command->command, $command->description, $command->isEphemeral ?? false),
                $this->client->call(new M\GetMyCommands($this->scope($scope), $language)),
            );
        } catch (InvalidArgumentException $exception) {
            throw MappingException::because('Invalid bot command.', $exception);
        }
    }

    public function deleteCommands(Bot\CommandScope $scope, ?string $language): void
    {
        $this->client->call(new M\DeleteMyCommands($this->scope($scope), $language));
    }

    public function name(?string $language): string
    {
        return $this->client->call(new M\GetMyName($language))->name;
    }

    public function setName(string $name, ?string $language): void
    {
        $this->client->call(new M\SetMyName($name, $language));
    }

    public function description(?string $language): string
    {
        return $this->client->call(new M\GetMyDescription($language))->description;
    }

    public function setDescription(string $description, ?string $language): void
    {
        $this->client->call(new M\SetMyDescription($description, $language));
    }

    public function shortDescription(?string $language): string
    {
        return $this->client->call(new M\GetMyShortDescription($language))->shortDescription;
    }

    public function setShortDescription(string $description, ?string $language): void
    {
        $this->client->call(new M\SetMyShortDescription($description, $language));
    }

    public function menuButton(?ChatId $chat): Bot\MenuButton
    {
        $button = $this->client->call(new M\GetChatMenuButton($chat?->value));

        try {
            return match (true) {
                $button instanceof W\MenuButtonCommands => new Bot\CommandsMenuButton(),
                $button instanceof W\MenuButtonWebApp => new Bot\WebAppMenuButton($button->text, new Url($button->webApp->url)),
                default => new Bot\DefaultMenuButton(),
            };
        } catch (InvalidArgumentException $exception) {
            throw MappingException::because('Invalid menu button.', $exception);
        }
    }

    public function setMenuButton(Bot\MenuButton $button, ?ChatId $chat): void
    {
        $this->client->call(new M\SetChatMenuButton($chat?->value, match (true) {
            $button instanceof Bot\CommandsMenuButton => new W\MenuButtonCommands(),
            $button instanceof Bot\WebAppMenuButton => new W\MenuButtonWebApp($button->text, new W\WebAppInfo($button->url->value)),
            $button instanceof Bot\DefaultMenuButton => new W\MenuButtonDefault(),
            default => throw new LogicException(sprintf('Unsupported menu button %s.', $button::class)),
        }));
    }

    public function defaultAdministratorRights(bool $forChannels): AdministratorRights
    {
        return Inbound\ChatMapper::rights($this->client->call(new M\GetMyDefaultAdministratorRights(Flag::orNull($forChannels))));
    }

    public function setDefaultAdministratorRights(?AdministratorRights $rights, bool $forChannels): void
    {
        $this->client->call(new M\SetMyDefaultAdministratorRights(
            $rights === null ? null : new W\ChatAdministratorRights(...$this->chats->rights($rights)),
            Flag::orNull($forChannels),
        ));
    }

    public function setProfilePhoto(LocalFile $photo): void
    {
        $this->client->call(new M\SetMyProfilePhoto(new W\InputProfilePhotoStatic($this->files->upload($photo))));
    }

    public function setProfileAnimation(LocalFile $animation, ?Duration $mainFrame): void
    {
        $this->client->call(new M\SetMyProfilePhoto(new W\InputProfilePhotoAnimated($this->files->upload($animation), $mainFrame === null ? null : (float) $mainFrame->seconds)));
    }

    public function removeProfilePhoto(): void
    {
        $this->client->call(new M\RemoveMyProfilePhoto());
    }

    public function change(Bot\BotSettingsChange $settings): void
    {
        $this->client->call(new M\SetMySettings(
            supportsInlineQueries: $settings->supportsInlineQueries,
            inlineQueryPlaceholder: $settings->inlineQueryPlaceholder,
            needsInlineQueryLocation: $settings->needsInlineQueryLocation,
            inlineFeedbackShareDenominator: $settings->inlineFeedback?->value,
            canJoinGroups: $settings->canJoinGroups,
            canReadAllGroupMessages: $settings->canReadAllGroupMessages,
            canConnectToBusiness: $settings->canConnectToBusiness,
            canManageBots: $settings->canManageBots,
            supportsGuestQueries: $settings->supportsGuestQueries,
            supportsJoinRequestQueries: $settings->supportsJoinRequestQueries,
            hasTopicsEnabled: $settings->hasTopicsEnabled,
            allowsUsersToCreateTopics: $settings->allowsUsersToCreateTopics,
            hasTopicSidebar: $settings->hasTopicSidebar,
            canCommunicateWithBots: $settings->canCommunicateWithBots,
            callbackQueryMode: $settings->callbackQueryMode?->value,
        ));
    }

    private function scope(Bot\CommandScope $scope): W\BotCommandScope
    {
        $chat = $scope->chat === null ? null : $this->users->chat($scope->chat);

        return match ($scope->kind) {
            Bot\CommandScopeKind::Default => new W\BotCommandScopeDefault(),
            Bot\CommandScopeKind::AllPrivateChats => new W\BotCommandScopeAllPrivateChats(),
            Bot\CommandScopeKind::AllGroupChats => new W\BotCommandScopeAllGroupChats(),
            Bot\CommandScopeKind::AllChatAdministrators => new W\BotCommandScopeAllChatAdministrators(),
            Bot\CommandScopeKind::Chat => new W\BotCommandScopeChat(self::required($chat)),
            Bot\CommandScopeKind::ChatAdministrators => new W\BotCommandScopeChatAdministrators(self::required($chat)),
            Bot\CommandScopeKind::ChatMember => new W\BotCommandScopeChatMember(self::required($chat), self::required($scope->user)->value),
        };
    }

    /**
     * Guaranteed by the factories of CommandScope.
     *
     * @template T
     *
     * @param T|null $value
     *
     * @return T
     */
    private static function required(mixed $value): mixed
    {
        return $value ?? throw new LogicException('Command scope lacks its chat or user.');
    }
}
