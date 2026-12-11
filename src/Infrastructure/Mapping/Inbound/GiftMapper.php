<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;

use EugeneErg\TelegramBotApiClient\Domain\Gift;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Currency;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;

/**
 * @internal
 */
final readonly class GiftMapper
{
    public function __construct(
        private UserMapper $users,
        private FileMapper $files,
        private TextMapper $texts,
    ) {}

    public function gift(W\Gift $gift): Gift\Gift
    {
        return new Gift\Gift(
            new Gift\GiftId($gift->id),
            $this->files->sticker($gift->sticker),
            $gift->starCount,
            $gift->upgradeStarCount,
            $gift->isPremium ?? false,
            $gift->totalCount === null || $gift->remainingCount === null ? null : new Gift\GiftLimit($gift->totalCount, $gift->remainingCount),
            $gift->personalTotalCount === null || $gift->personalRemainingCount === null ? null : new Gift\GiftLimit($gift->personalTotalCount, $gift->personalRemainingCount),
            $gift->publisherChat === null ? null : $this->users->chat($gift->publisherChat),
            $gift->hasColors ?? false,
            $gift->background === null ? null : new Gift\GiftBackground($gift->background->centerColor, $gift->background->edgeColor, $gift->background->textColor),
            $gift->uniqueGiftVariantCount,
        );
    }

    public function unique(W\UniqueGift $gift): Gift\UniqueGift
    {
        return new Gift\UniqueGift(
            new Gift\GiftId($gift->giftId),
            $gift->baseName,
            $gift->name,
            $gift->number,
            new Gift\UniqueGiftPart(
                $gift->model->name,
                $gift->model->rarityPerMille,
                $this->files->sticker($gift->model->sticker),
                rarity: $gift->model->rarity === null ? null : Gift\GiftRarity::tryFrom($gift->model->rarity),
            ),
            new Gift\UniqueGiftPart($gift->symbol->name, $gift->symbol->rarityPerMille, $this->files->sticker($gift->symbol->sticker)),
            new Gift\UniqueGiftPart($gift->backdrop->name, $gift->backdrop->rarityPerMille, colors: self::backdropColors($gift->backdrop->colors)),
            $gift->isPremium ?? false,
            $gift->isBurned ?? false,
            $gift->isFromBlockchain ?? false,
            $gift->publisherChat === null ? null : $this->users->chat($gift->publisherChat),
            $gift->colors === null ? null : self::colors($gift->colors),
        );
    }

    public function owned(W\OwnedGift $gift): Gift\OwnedGift
    {
        return match (true) {
            $gift instanceof W\OwnedGiftRegular => new Gift\OwnedRegularGift(
                $this->gift($gift->gift),
                UserMapper::date($gift->sendDate),
                self::ownedId($gift->ownedGiftId),
                $gift->senderUser === null ? null : $this->users->user($gift->senderUser),
                $this->texts->optional($gift->text, $gift->entities),
                $gift->isPrivate ?? false,
                $gift->isSaved ?? false,
                $gift->canBeUpgraded ?? false,
                $gift->wasRefunded ?? false,
                $gift->convertStarCount,
                $gift->prepaidUpgradeStarCount,
                $gift->isUpgradeSeparate ?? false,
                $gift->uniqueGiftNumber,
            ),
            $gift instanceof W\OwnedGiftUnique => new Gift\OwnedUniqueGift(
                $this->unique($gift->gift),
                UserMapper::date($gift->sendDate),
                self::ownedId($gift->ownedGiftId),
                $gift->senderUser === null ? null : $this->users->user($gift->senderUser),
                $gift->isSaved ?? false,
                $gift->canBeTransferred ?? false,
                $gift->transferStarCount,
                $gift->nextTransferDate === null ? null : UserMapper::date($gift->nextTransferDate),
            ),
            $gift instanceof W\UnknownOwnedGift => throw MappingException::unknown('owned gift', $gift->getDiscriminator()),
        };
    }

    public function ownedGifts(W\OwnedGifts $gifts): Gift\OwnedGifts
    {
        return new Gift\OwnedGifts($gifts->totalCount, array_map($this->owned(...), $gifts->gifts), $gifts->nextOffset === '' ? null : $gifts->nextOffset);
    }

    public function received(W\GiftInfo $info, bool $upgradePurchased): Service\GiftReceived
    {
        return new Service\GiftReceived(
            $this->gift($info->gift),
            self::ownedId($info->ownedGiftId),
            $this->texts->optional($info->text, $info->entities),
            $info->isPrivate ?? false,
            $info->canBeUpgraded ?? false,
            $info->convertStarCount,
            $info->prepaidUpgradeStarCount,
            $info->isUpgradeSeparate ?? false,
            $info->uniqueGiftNumber,
            $upgradePurchased,
        );
    }

    public function uniqueReceived(W\UniqueGiftInfo $info): Service\UniqueGiftReceived
    {
        return new Service\UniqueGiftReceived(
            $this->unique($info->gift),
            $info->origin,
            self::ownedId($info->ownedGiftId),
            $this->texts->optional($info->text, $info->entities),
            $info->isPrivate ?? false,
            $info->transferStarCount,
            $info->nextTransferDate === null ? null : UserMapper::date($info->nextTransferDate),
            $info->lastResaleCurrency === null || $info->lastResaleCurrency === '' || $info->lastResaleAmount === null
                ? null
                : new Money($info->lastResaleAmount, new Currency($info->lastResaleCurrency)),
        );
    }

    private static function ownedId(?string $id): ?Gift\OwnedGiftId
    {
        return $id === null || $id === '' ? null : new Gift\OwnedGiftId($id);
    }

    public static function colors(W\UniqueGiftColors $colors): Gift\UniqueGiftColors
    {
        return new Gift\UniqueGiftColors(
            new CustomEmojiId($colors->modelCustomEmojiId),
            new CustomEmojiId($colors->symbolCustomEmojiId),
            $colors->lightThemeMainColor,
            $colors->lightThemeOtherColors,
            $colors->darkThemeMainColor,
            $colors->darkThemeOtherColors,
        );
    }

    public static function backdropColors(W\UniqueGiftBackdropColors $colors): Gift\BackdropColors
    {
        return new Gift\BackdropColors($colors->centerColor, $colors->edgeColor, $colors->symbolColor, $colors->textColor);
    }
}
