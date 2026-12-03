<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use EugeneErg\TelegramBotApiClient\Application\Port\GiftGateway;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\Gift\GiftId;
use EugeneErg\TelegramBotApiClient\Domain\Gift\GiftQuery;
use EugeneErg\TelegramBotApiClient\Domain\Gift\OwnedGifts;
use EugeneErg\TelegramBotApiClient\Domain\Gift\PremiumPeriod;
use EugeneErg\TelegramBotApiClient\Domain\Gift\SavedFilter;
use EugeneErg\TelegramBotApiClient\Domain\Gift\UniqueGift;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound\GiftMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\Flag;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\TextMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\UserMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;

/**
 * @internal
 */
final readonly class GiftAdapter implements GiftGateway
{
    public function __construct(
        private RawClientInterface $client,
        private GiftMapper $gifts,
        private UserMapper $users,
        private TextMapper $texts,
    ) {}

    public function available(): array
    {
        return array_map($this->gifts->gift(...), $this->client->call(new M\GetAvailableGifts())->gifts);
    }

    public function send(UserId|ChatReference $to, GiftId $gift, ?MessageText $text, bool $payForUpgrade): void
    {
        $this->client->call(new M\SendGift(...[
            'userId' => $to instanceof UserId ? $to->value : null,
            'chatId' => $to instanceof ChatReference ? $this->users->chat($to) : null,
            'giftId' => $gift->value,
            'payForUpgrade' => Flag::orNull($payForUpgrade),
            ...$this->text($text),
        ]));
    }

    public function giftPremium(UserId $user, PremiumPeriod $period, ?MessageText $text): void
    {
        $this->client->call(new M\GiftPremiumSubscription(...[
            'userId' => $user->value,
            'monthCount' => $period->value,
            'starCount' => $period->stars(),
            ...$this->text($text),
        ]));
    }

    public function ofUser(UserId $user, GiftQuery $query): OwnedGifts
    {
        return $this->gifts->ownedGifts($this->client->call(new M\GetUserGifts(...['userId' => $user->value, ...self::query($query)])));
    }

    public function ofChat(ChatReference $chat, GiftQuery $query, SavedFilter $saved): OwnedGifts
    {
        return $this->gifts->ownedGifts($this->client->call(new M\GetChatGifts(...[
            'chatId' => $this->users->chat($chat),
            ...self::saved($saved),
            ...self::query($query),
        ])));
    }

    public function unique(string $name): UniqueGift
    {
        return $this->gifts->unique($this->client->call(new M\GetUniqueGift($name)));
    }

    /**
     * Telegram's filters exclude kinds; the domain query includes them.
     *
     * @return array{excludeUnlimited: ?bool, excludeLimitedUpgradable: ?bool, excludeLimitedNonUpgradable: ?bool, excludeUnique: ?bool, excludeFromBlockchain: ?bool, sortByPrice: ?bool, offset: ?string, limit: int}
     */
    public static function query(GiftQuery $query): array
    {
        return [
            'excludeUnlimited' => Flag::orNull(!$query->unlimited),
            'excludeLimitedUpgradable' => Flag::orNull(!$query->limitedUpgradable),
            'excludeLimitedNonUpgradable' => Flag::orNull(!$query->limitedNonUpgradable),
            'excludeUnique' => Flag::orNull(!$query->unique),
            'excludeFromBlockchain' => Flag::orNull(!$query->fromBlockchain),
            'sortByPrice' => Flag::orNull($query->sortByPrice),
            'offset' => $query->offset === '' ? null : $query->offset,
            'limit' => $query->limit,
        ];
    }

    /**
     * @return array{excludeSaved: ?bool, excludeUnsaved: ?bool}
     */
    public static function saved(SavedFilter $saved): array
    {
        return [
            'excludeSaved' => $saved === SavedFilter::UnsavedOnly ? true : null,
            'excludeUnsaved' => $saved === SavedFilter::SavedOnly ? true : null,
        ];
    }

    /**
     * @return array{text?: string, textParseMode?: ?string, textEntities?: ?list<W\MessageEntity>}
     */
    private function text(?MessageText $text): array
    {
        if ($text === null) {
            return [];
        }

        $parts = $this->texts->text($text);

        return ['text' => $parts['text'], 'textParseMode' => $parts['parseMode'], 'textEntities' => $parts['entities']];
    }
}
