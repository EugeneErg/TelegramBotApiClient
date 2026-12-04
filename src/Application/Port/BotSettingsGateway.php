<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Bot\BotCommand;
use EugeneErg\TelegramBotApiClient\Domain\Bot\BotSettingsChange;
use EugeneErg\TelegramBotApiClient\Domain\Bot\CommandScope;
use EugeneErg\TelegramBotApiClient\Domain\Bot\MenuButton;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdministratorRights;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;

/**
 * How the bot presents itself: commands, name, descriptions, menu button, photo, settings.
 *
 * @throws TelegramExceptionInterface from every method
 *
 * @internal
 */
interface BotSettingsGateway
{
    /**
     * @param list<BotCommand> $commands
     */
    public function setCommands(array $commands, CommandScope $scope, ?string $language): void;

    /**
     * @return list<BotCommand>
     */
    public function commands(CommandScope $scope, ?string $language): array;

    public function deleteCommands(CommandScope $scope, ?string $language): void;

    public function name(?string $language): string;

    public function setName(string $name, ?string $language): void;

    public function description(?string $language): string;

    public function setDescription(string $description, ?string $language): void;

    public function shortDescription(?string $language): string;

    public function setShortDescription(string $description, ?string $language): void;

    public function menuButton(?ChatId $chat): MenuButton;

    public function setMenuButton(MenuButton $button, ?ChatId $chat): void;

    public function defaultAdministratorRights(bool $forChannels): AdministratorRights;

    public function setDefaultAdministratorRights(?AdministratorRights $rights, bool $forChannels): void;

    public function setProfilePhoto(LocalFile $photo): void;

    public function setProfileAnimation(LocalFile $animation, ?Duration $mainFrame): void;

    public function removeProfilePhoto(): void;

    public function change(BotSettingsChange $settings): void;
}
