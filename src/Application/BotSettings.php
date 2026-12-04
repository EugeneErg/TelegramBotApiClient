<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application;

use EugeneErg\TelegramBotApiClient\Application\Port\BotSettingsGateway;
use EugeneErg\TelegramBotApiClient\Domain\Bot\BotCommand;
use EugeneErg\TelegramBotApiClient\Domain\Bot\BotSettingsChange;
use EugeneErg\TelegramBotApiClient\Domain\Bot\CommandScope;
use EugeneErg\TelegramBotApiClient\Domain\Bot\MenuButton;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdministratorRights;
use EugeneErg\TelegramBotApiClient\Domain\Chat\PrivateChat;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use InvalidArgumentException;

/**
 * How the bot presents itself: $bot->settings()->setCommands([...]).
 *
 * Texts can be localized: $language is a two-letter ISO 639-1 code; null sets the text
 * for users whose language has no dedicated text.
 */
final readonly class BotSettings
{
    public const MAX_COMMANDS = 100;

    /**
     * @internal created by Telegram; use Telegram::bot() and the methods that return this object
     */
    public function __construct(private BotSettingsGateway $settings) {}

    /**
     * Replaces the list of commands for the scope and language.
     *
     * @param list<BotCommand> $commands up to 100, with unique names
     *
     * @throws TelegramExceptionInterface
     */
    public function setCommands(array $commands, ?CommandScope $scope = null, ?string $language = null): void
    {
        Elements::check($commands, 'Bot commands', BotCommand::class);

        if (count($commands) > self::MAX_COMMANDS) {
            throw new InvalidArgumentException(sprintf('At most %d commands can be set.', self::MAX_COMMANDS));
        }

        $names = array_map(static fn(BotCommand $command): string => $command->name, $commands);

        if (count($names) !== count(array_unique($names))) {
            throw new InvalidArgumentException('Command names must be unique.');
        }

        $this->settings->setCommands($commands, $scope ?? CommandScope::default(), self::language($language));
    }

    /**
     * @throws TelegramExceptionInterface
     *
     * @return list<BotCommand>
     */
    public function commands(?CommandScope $scope = null, ?string $language = null): array
    {
        return $this->settings->commands($scope ?? CommandScope::default(), self::language($language));
    }

    /**
     * Users of the scope then see the commands of a wider scope.
     *
     * @throws TelegramExceptionInterface
     */
    public function deleteCommands(?CommandScope $scope = null, ?string $language = null): void
    {
        $this->settings->deleteCommands($scope ?? CommandScope::default(), self::language($language));
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function name(?string $language = null): string
    {
        return $this->settings->name(self::language($language));
    }

    /**
     * @param ?string $name 0-64 characters; null removes the name dedicated to the language
     *
     * @throws TelegramExceptionInterface
     */
    public function setName(?string $name, ?string $language = null): void
    {
        $this->settings->setName(self::text($name, 64, 'Bot name'), self::language($language));
    }

    /**
     * Shown in an empty private chat with the bot.
     *
     * @throws TelegramExceptionInterface
     */
    public function description(?string $language = null): string
    {
        return $this->settings->description(self::language($language));
    }

    /**
     * @param ?string $description 0-512 characters; null removes the description dedicated to the language
     *
     * @throws TelegramExceptionInterface
     */
    public function setDescription(?string $description, ?string $language = null): void
    {
        $this->settings->setDescription(self::text($description, 512, 'Bot description'), self::language($language));
    }

    /**
     * Shown on the bot's profile page and with links to the bot.
     *
     * @throws TelegramExceptionInterface
     */
    public function shortDescription(?string $language = null): string
    {
        return $this->settings->shortDescription(self::language($language));
    }

    /**
     * @param ?string $description 0-120 characters; null removes the description dedicated to the language
     *
     * @throws TelegramExceptionInterface
     */
    public function setShortDescription(?string $description, ?string $language = null): void
    {
        $this->settings->setShortDescription(self::text($description, 120, 'Short description'), self::language($language));
    }

    /**
     * @param PrivateChat|User|ChatId|int|null $chat a private chat; null for the bot's default button
     *
     * @throws TelegramExceptionInterface
     */
    public function menuButton(PrivateChat|User|ChatId|int|null $chat = null): MenuButton
    {
        return $this->settings->menuButton(self::privateChat($chat));
    }

    /**
     * @param PrivateChat|User|ChatId|int|null $chat a private chat; null changes the bot's default button
     *
     * @throws TelegramExceptionInterface
     */
    public function setMenuButton(MenuButton $button, PrivateChat|User|ChatId|int|null $chat = null): void
    {
        $this->settings->setMenuButton($button, self::privateChat($chat));
    }

    /**
     * Rights suggested to users who add the bot to a group (or a channel) as administrator.
     *
     * @throws TelegramExceptionInterface
     */
    public function defaultAdministratorRights(bool $forChannels = false): AdministratorRights
    {
        return $this->settings->defaultAdministratorRights($forChannels);
    }

    /**
     * @param ?AdministratorRights $rights null clears the suggestion
     *
     * @throws TelegramExceptionInterface
     */
    public function setDefaultAdministratorRights(?AdministratorRights $rights, bool $forChannels = false): void
    {
        $this->settings->setDefaultAdministratorRights($rights, $forChannels);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function setProfilePhoto(LocalFile $photo): void
    {
        $this->settings->setProfilePhoto($photo);
    }

    /**
     * @param LocalFile $animation MPEG4 video
     * @param ?Duration $mainFrame moment of the frame used as a static photo; the first frame by default
     *
     * @throws TelegramExceptionInterface
     */
    public function setProfileAnimation(LocalFile $animation, ?Duration $mainFrame = null): void
    {
        $this->settings->setProfileAnimation($animation, $mainFrame);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function removeProfilePhoto(): void
    {
        $this->settings->removeProfilePhoto();
    }

    /**
     * Changes the settings available in @BotFather: inline mode, groups, privacy mode, topics...
     *
     * @throws TelegramExceptionInterface
     */
    public function change(BotSettingsChange $settings): void
    {
        $this->settings->change($settings);
    }

    private static function language(?string $language): ?string
    {
        if ($language !== null && preg_match('/^[a-z]{2}$/D', $language) !== 1) {
            throw new InvalidArgumentException(sprintf('"%s" is not a two-letter ISO 639-1 language code.', $language));
        }

        return $language;
    }

    private static function text(?string $text, int $max, string $what): string
    {
        if ($text !== null && mb_strlen($text) > $max) {
            throw new InvalidArgumentException(sprintf('%s must be at most %d characters.', $what, $max));
        }

        return $text ?? '';
    }

    private static function privateChat(PrivateChat|User|ChatId|int|null $chat): ?ChatId
    {
        return match (true) {
            $chat instanceof PrivateChat => $chat->id,
            // The private chat with a user has the user's id.
            $chat instanceof User => new ChatId($chat->id->value),
            is_int($chat) => new ChatId($chat),
            default => $chat,
        };
    }
}
