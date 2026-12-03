<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Application\Port\UserGateway;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\PreparedKeyboardButtonId;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RequestChatButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RequestManagedBotButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RequestUsersButton;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Domain\User\ProfileAudios;
use EugeneErg\TelegramBotApiClient\Domain\User\ProfilePhotos;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;

final readonly class UserAdapter implements UserGateway
{
    public function __construct(
        private RawClientInterface $client,
        private Inbound\FileMapper $files,
        private Inbound\BoostMapper $boosts,
        private Outbound\UserMapper $users,
        private Outbound\TextMapper $texts,
        private Outbound\KeyboardMapper $keyboards,
    ) {}

    public function prepareKeyboardButton(UserId $user, RequestUsersButton|RequestChatButton|RequestManagedBotButton $button): PreparedKeyboardButtonId
    {
        return new PreparedKeyboardButtonId($this->client->call(new M\SavePreparedKeyboardButton($user->value, $this->keyboards->keyboardButton($button)))->id);
    }

    public function profilePhotos(UserId $user, int $offset, int $limit): ProfilePhotos
    {
        $photos = $this->client->call(new M\GetUserProfilePhotos($user->value, $offset === 0 ? null : $offset, $limit));

        return new ProfilePhotos($photos->totalCount, array_map($this->files->photoSizes(...), $photos->photos));
    }

    public function profileAudios(UserId $user, int $offset, int $limit): ProfileAudios
    {
        $audios = $this->client->call(new M\GetUserProfileAudios($user->value, $offset === 0 ? null : $offset, $limit));

        return new ProfileAudios($audios->totalCount, array_map($this->files->audio(...), $audios->audios));
    }

    public function setEmojiStatus(UserId $user, ?CustomEmojiId $emoji, ?DateTimeImmutable $until): void
    {
        // An empty string removes the status.
        $this->client->call(new M\SetUserEmojiStatus($user->value, $emoji->value ?? '', $until?->getTimestamp()));
    }

    public function boosts(UserId $user, ChatReference $chat): array
    {
        return array_map($this->boosts->boost(...), $this->client->call(new M\GetUserChatBoosts($this->users->chat($chat), $user->value))->boosts);
    }

    public function verify(UserId|ChatReference $target, ?MessageText $description): void
    {
        $text = $description === null ? null : $this->texts->text($description);
        $parts = [
            'customDescription' => $text['text'] ?? null,
            'customDescriptionParseMode' => $text['parseMode'] ?? null,
            'customDescriptionEntities' => $text['entities'] ?? null,
        ];

        $this->client->call($target instanceof UserId
            ? new M\VerifyUser(...['userId' => $target->value, ...$parts])
            : new M\VerifyChat(...['chatId' => $this->users->chat($target), ...$parts]));
    }

    public function removeVerification(UserId|ChatReference $target): void
    {
        $this->client->call($target instanceof UserId
            ? new M\RemoveUserVerification($target->value)
            : new M\RemoveChatVerification($this->users->chat($target)));
    }
}
