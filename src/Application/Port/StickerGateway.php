<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\FileInfo;
use EugeneErg\TelegramBotApiClient\Domain\File\FileSource;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\File\MaskPosition;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerFile;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerFormat;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerKind;
use EugeneErg\TelegramBotApiClient\Domain\Sticker\NewSticker;
use EugeneErg\TelegramBotApiClient\Domain\Sticker\StickerSet;
use EugeneErg\TelegramBotApiClient\Domain\Sticker\StickerSetName;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;

/**
 * Sticker sets.
 *
 * @throws TelegramExceptionInterface from every method
 *
 * @internal
 */
interface StickerGateway
{
    public function set(StickerSetName $name): StickerSet;

    /**
     * @param list<CustomEmojiId> $emoji
     *
     * @return list<StickerFile>
     */
    public function customEmoji(array $emoji): array;

    public function upload(UserId $owner, LocalFile $file, StickerFormat $format): FileInfo;

    /**
     * @param non-empty-list<NewSticker> $stickers
     */
    public function create(UserId $owner, StickerSetName $name, string $title, array $stickers, StickerKind $kind, bool $needsRepainting): void;

    public function add(UserId $owner, StickerSetName $name, NewSticker $sticker): void;

    public function replace(UserId $owner, StickerSetName $name, FileId $old, NewSticker $sticker): void;

    public function move(FileId $sticker, int $position): void;

    public function remove(FileId $sticker): void;

    /**
     * @param non-empty-list<string> $emoji
     */
    public function setEmoji(FileId $sticker, array $emoji): void;

    /**
     * @param list<string> $keywords
     */
    public function setKeywords(FileId $sticker, array $keywords): void;

    public function setMaskPosition(FileId $sticker, ?MaskPosition $position): void;

    public function setTitle(StickerSetName $name, string $title): void;

    public function setThumbnail(StickerSetName $name, UserId $owner, ?FileSource $thumbnail, StickerFormat $format): void;

    public function setCustomEmojiThumbnail(StickerSetName $name, ?CustomEmojiId $emoji): void;

    public function delete(StickerSetName $name): void;
}
