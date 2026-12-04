<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Boost\ChatBoost;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\PreparedKeyboardButtonId;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RequestChatButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RequestManagedBotButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RequestUsersButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Passport\PassportElementError;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Domain\User\ProfileAudios;
use EugeneErg\TelegramBotApiClient\Domain\User\ProfilePhotos;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;

/**
 * Information about users and actions on them outside chats.
 *
 * @throws TelegramExceptionInterface from every method
 *
 * @internal
 */
interface UserGateway
{
    public function profilePhotos(UserId $user, int $offset, int $limit): ProfilePhotos;

    public function profileAudios(UserId $user, int $offset, int $limit): ProfileAudios;

    public function setEmojiStatus(UserId $user, ?CustomEmojiId $emoji, ?DateTimeImmutable $until): void;

    /**
     * @return list<ChatBoost>
     */
    public function boosts(UserId $user, ChatReference $chat): array;

    public function verify(UserId|ChatReference $target, ?MessageText $description): void;

    public function removeVerification(UserId|ChatReference $target): void;

    /**
     * @throws TelegramExceptionInterface
     */
    public function prepareKeyboardButton(UserId $user, RequestUsersButton|RequestChatButton|RequestManagedBotButton $button): PreparedKeyboardButtonId;

    /**
     * @param int<1, 20> $limit
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<Message>
     */
    public function personalChatMessages(UserId $user, int $limit): array;

    /**
     * @param non-empty-list<PassportElementError> $errors
     *
     * @throws TelegramExceptionInterface
     */
    public function setPassportErrors(UserId $user, array $errors): void;
}
