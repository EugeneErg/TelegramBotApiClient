<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use EugeneErg\TelegramBotApiClient\Application\Port\StickerGateway;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\FileInfo;
use EugeneErg\TelegramBotApiClient\Domain\File\FileSource;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\File\MaskPosition;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerFormat;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerKind;
use EugeneErg\TelegramBotApiClient\Domain\Sticker\NewSticker;
use EugeneErg\TelegramBotApiClient\Domain\Sticker\StickerSet;
use EugeneErg\TelegramBotApiClient\Domain\Sticker\StickerSetName;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\Flag;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use InvalidArgumentException;
use ValueError;

/**
 * @internal
 */
final readonly class StickerAdapter implements StickerGateway
{
    public function __construct(
        private RawClientInterface $client,
        private Inbound\FileMapper $inbound,
        private Outbound\FileMapper $files,
    ) {}

    public function set(StickerSetName $name): StickerSet
    {
        $set = $this->client->call(new M\GetStickerSet($name->value));

        try {
            return new StickerSet(
                new StickerSetName($set->name),
                $set->title,
                StickerKind::from($set->stickerType),
                array_map($this->inbound->sticker(...), $set->stickers),
                $set->thumbnail === null ? null : $this->inbound->photoSize($set->thumbnail),
            );
        } catch (InvalidArgumentException|ValueError $exception) {
            throw MappingException::because('Invalid sticker set.', $exception);
        }
    }

    public function customEmoji(array $emoji): array
    {
        return array_map(
            $this->inbound->sticker(...),
            $this->client->call(new M\GetCustomEmojiStickers(array_map(static fn(CustomEmojiId $id): string => $id->value, $emoji))),
        );
    }

    public function upload(UserId $owner, LocalFile $file, StickerFormat $format): FileInfo
    {
        $uploaded = $this->client->call(new M\UploadStickerFile($owner->value, $this->files->upload($file), $format->value));

        return $this->inbound->info($uploaded->fileId, $uploaded->fileUniqueId, $uploaded->fileSize);
    }

    public function create(UserId $owner, StickerSetName $name, string $title, array $stickers, StickerKind $kind, bool $needsRepainting): void
    {
        $this->client->call(new M\CreateNewStickerSet(
            userId: $owner->value,
            name: $name->value,
            title: $title,
            stickers: array_map($this->sticker(...), $stickers),
            stickerType: $kind === StickerKind::Regular ? null : $kind->value,
            needsRepainting: Flag::orNull($needsRepainting),
        ));
    }

    public function add(UserId $owner, StickerSetName $name, NewSticker $sticker): void
    {
        $this->client->call(new M\AddStickerToSet($owner->value, $name->value, $this->sticker($sticker)));
    }

    public function replace(UserId $owner, StickerSetName $name, FileId $old, NewSticker $sticker): void
    {
        $this->client->call(new M\ReplaceStickerInSet($owner->value, $name->value, $old->value, $this->sticker($sticker)));
    }

    public function move(FileId $sticker, int $position): void
    {
        $this->client->call(new M\SetStickerPositionInSet($sticker->value, $position));
    }

    public function remove(FileId $sticker): void
    {
        $this->client->call(new M\DeleteStickerFromSet($sticker->value));
    }

    public function setEmoji(FileId $sticker, array $emoji): void
    {
        $this->client->call(new M\SetStickerEmojiList($sticker->value, $emoji));
    }

    public function setKeywords(FileId $sticker, array $keywords): void
    {
        $this->client->call(new M\SetStickerKeywords($sticker->value, $keywords));
    }

    public function setMaskPosition(FileId $sticker, ?MaskPosition $position): void
    {
        $this->client->call(new M\SetStickerMaskPosition($sticker->value, $position === null ? null : self::mask($position)));
    }

    public function setTitle(StickerSetName $name, string $title): void
    {
        $this->client->call(new M\SetStickerSetTitle($name->value, $title));
    }

    public function setThumbnail(StickerSetName $name, UserId $owner, ?FileSource $thumbnail, StickerFormat $format): void
    {
        $this->client->call(new M\SetStickerSetThumbnail($name->value, $owner->value, $format->value, $thumbnail === null ? null : $this->files->source($thumbnail)));
    }

    public function setCustomEmojiThumbnail(StickerSetName $name, ?CustomEmojiId $emoji): void
    {
        $this->client->call(new M\SetCustomEmojiStickerSetThumbnail($name->value, $emoji?->value));
    }

    public function delete(StickerSetName $name): void
    {
        $this->client->call(new M\DeleteStickerSet($name->value));
    }

    private function sticker(NewSticker $sticker): W\InputSticker
    {
        return new W\InputSticker(
            $this->files->source($sticker->file),
            $sticker->format->value,
            $sticker->emoji,
            $sticker->maskPosition === null ? null : self::mask($sticker->maskPosition),
            $sticker->keywords === [] ? null : $sticker->keywords,
        );
    }

    private static function mask(MaskPosition $position): W\MaskPosition
    {
        return new W\MaskPosition($position->point, $position->xShift, $position->yShift, $position->scale);
    }
}
