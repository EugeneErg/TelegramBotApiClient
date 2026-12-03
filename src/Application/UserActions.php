<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Application\Port\UserGateway;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Boost\ChatBoost;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\PreparedKeyboardButtonId;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RequestChatButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RequestManagedBotButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RequestUsersButton;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Domain\User\ProfileAudios;
use EugeneErg\TelegramBotApiClient\Domain\User\ProfilePhotos;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use InvalidArgumentException;

/**
 * One user: $bot->user($message->from)->profilePhotos().
 */
final readonly class UserActions
{
    public function __construct(
        public UserId $user,
        private UserGateway $users,
    ) {}

    /**
     * @param int $limit 1-100
     *
     * @throws TelegramExceptionInterface
     */
    public function profilePhotos(int $offset = 0, int $limit = 100): ProfilePhotos
    {
        self::page($offset, $limit);

        return $this->users->profilePhotos($this->user, $offset, $limit);
    }

    /**
     * @param int $limit 1-100
     *
     * @throws TelegramExceptionInterface
     */
    public function profileAudios(int $offset = 0, int $limit = 100): ProfileAudios
    {
        self::page($offset, $limit);

        return $this->users->profileAudios($this->user, $offset, $limit);
    }

    /**
     * The user must have allowed it with requestEmojiStatusAccess in a Mini App.
     *
     * @param ?CustomEmojiId $emoji null removes the status
     *
     * @throws TelegramExceptionInterface
     */
    public function setEmojiStatus(?CustomEmojiId $emoji, ?DateTimeImmutable $until = null): void
    {
        $this->users->setEmojiStatus($this->user, $emoji, $until);
    }

    /**
     * Boosts the user gave to a chat where the bot is an administrator.
     *
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<ChatBoost>
     */
    public function boostsIn(Chat|ChatReference|int $chat): array
    {
        return $this->users->boosts($this->user, match (true) {
            $chat instanceof Chat => $chat->id,
            is_int($chat) => new ChatId($chat),
            default => $chat,
        });
    }

    /**
     * Verifies the user on behalf of the organization the bot represents.
     *
     * @param MessageText|string|null $description 0-70 characters, only text links; allowed for some organizations only
     *
     * @throws TelegramExceptionInterface
     */
    public function verify(MessageText|string|null $description = null): void
    {
        $this->users->verify($this->user, Verification::description($description));
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function removeVerification(): void
    {
        $this->users->removeVerification($this->user);
    }

    /**
     * Stores a button that a Mini App can show to this user (requesting users, a chat or a managed bot).
     *
     * @throws TelegramExceptionInterface
     */
    public function prepareKeyboardButton(RequestUsersButton|RequestChatButton|RequestManagedBotButton $button): PreparedKeyboardButtonId
    {
        return $this->users->prepareKeyboardButton($this->user, $button);
    }

    private static function page(int $offset, int $limit): void
    {
        if ($offset < 0 || $limit < 1 || $limit > 100) {
            throw new InvalidArgumentException('Read 1-100 items from a non-negative offset.');
        }
    }
}
