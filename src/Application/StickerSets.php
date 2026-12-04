<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application;

use EugeneErg\TelegramBotApiClient\Application\Port\StickerGateway;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\FileInfo;
use EugeneErg\TelegramBotApiClient\Domain\File\FileSource;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\File\MaskPosition;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerFile;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerFormat;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerKind;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\Sticker\NewSticker;
use EugeneErg\TelegramBotApiClient\Domain\Sticker\StickerSet;
use EugeneErg\TelegramBotApiClient\Domain\Sticker\StickerSetName;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use InvalidArgumentException;

/**
 * Sticker sets created by the bot: $bot->stickers()->create(...). The owner is the user the set belongs to;
 * the bot manages it on their behalf. A set name is unambiguous, so a string is accepted for it.
 */
final readonly class StickerSets
{
    /**
     * @internal created by Telegram; use Telegram::bot() and the methods that return this object
     */
    public function __construct(private StickerGateway $stickers) {}

    /**
     * @throws TelegramExceptionInterface
     */
    public function get(StickerSetName|string $name): StickerSet
    {
        return $this->stickers->set(StickerSetName::of($name));
    }

    /**
     * Stickers of custom emoji, e.g. from entities of a message; up to 200 at once.
     *
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<StickerFile>
     */
    public function customEmoji(CustomEmojiId ...$emoji): array
    {
        if ($emoji === [] || count($emoji) > 200) {
            throw new InvalidArgumentException('Pass 1-200 custom emoji.');
        }

        return $this->stickers->customEmoji(array_values($emoji));
    }

    /**
     * Uploads a file once to use it in several sets.
     *
     * @throws TelegramExceptionInterface
     */
    public function upload(User|UserId|int $owner, LocalFile $file, StickerFormat $format): FileInfo
    {
        return $this->stickers->upload(self::user($owner), $file, $format);
    }

    /**
     * @param StickerSetName|string $name must end in "_by_<bot username>"
     * @param string $title 1-64 characters
     * @param non-empty-list<NewSticker> $stickers 1-50 stickers
     * @param bool $needsRepainting custom emoji only: repaint to the text color where used
     *
     * @throws TelegramExceptionInterface
     */
    public function create(
        User|UserId|int $owner,
        StickerSetName|string $name,
        string $title,
        array $stickers,
        StickerKind $kind = StickerKind::Regular,
        bool $needsRepainting = false,
    ): void {
        Elements::check($stickers, 'New stickers', NewSticker::class);

        if ($stickers === [] || count($stickers) > 50) {
            throw new InvalidArgumentException('A new set has 1-50 stickers.');
        }

        if ($needsRepainting && $kind !== StickerKind::CustomEmoji) {
            throw new InvalidArgumentException('Only custom emoji can be repainted.');
        }

        $this->stickers->create(self::user($owner), StickerSetName::of($name), self::title($title), array_values($stickers), $kind, $needsRepainting);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function add(User|UserId|int $owner, StickerSetName|string $name, NewSticker $sticker): void
    {
        $this->stickers->add(self::user($owner), StickerSetName::of($name), $sticker);
    }

    /**
     * Puts a new sticker in place of an existing one, keeping its position.
     *
     * @throws TelegramExceptionInterface
     */
    public function replace(User|UserId|int $owner, StickerSetName|string $name, StickerFile|FileId $old, NewSticker $sticker): void
    {
        $this->stickers->replace(self::user($owner), StickerSetName::of($name), self::file($old), $sticker);
    }

    /**
     * @param int $position zero-based
     *
     * @throws TelegramExceptionInterface
     */
    public function move(StickerFile|FileId $sticker, int $position): void
    {
        if ($position < 0) {
            throw new InvalidArgumentException('Position is zero-based.');
        }

        $this->stickers->move(self::file($sticker), $position);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function remove(StickerFile|FileId $sticker): void
    {
        $this->stickers->remove(self::file($sticker));
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function setEmoji(StickerFile|FileId $sticker, string $first, string ...$others): void
    {
        $emoji = [$first, ...array_values($others)];

        if (count($emoji) > 20) {
            throw new InvalidArgumentException('A sticker has 1-20 emoji.');
        }

        $this->stickers->setEmoji(self::file($sticker), $emoji);
    }

    /**
     * Regular and custom emoji stickers only; no keywords removes them.
     *
     * @throws TelegramExceptionInterface
     */
    public function setKeywords(StickerFile|FileId $sticker, string ...$keywords): void
    {
        if (count($keywords) > 20 || mb_strlen(implode('', $keywords)) > 64) {
            throw new InvalidArgumentException('A sticker has up to 20 keywords of up to 64 characters in total.');
        }

        $this->stickers->setKeywords(self::file($sticker), array_values($keywords));
    }

    /**
     * Masks only; null removes the position.
     *
     * @throws TelegramExceptionInterface
     */
    public function setMaskPosition(StickerFile|FileId $sticker, ?MaskPosition $position): void
    {
        $this->stickers->setMaskPosition(self::file($sticker), $position);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function rename(StickerSetName|string $name, string $title): void
    {
        $this->stickers->setTitle(StickerSetName::of($name), self::title($title));
    }

    /**
     * Regular and mask sets: a 100x100 .WEBP/.PNG image, a .TGS animation or a .WEBM video.
     *
     * @throws TelegramExceptionInterface
     */
    public function setThumbnail(StickerSetName|string $name, User|UserId|int $owner, FileSource $thumbnail, StickerFormat $format): void
    {
        $this->stickers->setThumbnail(StickerSetName::of($name), self::user($owner), $thumbnail, $format);
    }

    /**
     * The first sticker of the set becomes the thumbnail.
     *
     * @throws TelegramExceptionInterface
     */
    public function removeThumbnail(StickerSetName|string $name, User|UserId|int $owner): void
    {
        $this->stickers->setThumbnail(StickerSetName::of($name), self::user($owner), null, StickerFormat::Static);
    }

    /**
     * Custom emoji sets: one of its emoji as the thumbnail; null makes the first sticker the thumbnail.
     *
     * @throws TelegramExceptionInterface
     */
    public function setCustomEmojiThumbnail(StickerSetName|string $name, ?CustomEmojiId $emoji): void
    {
        $this->stickers->setCustomEmojiThumbnail(StickerSetName::of($name), $emoji);
    }

    /**
     * Only sets created by the bot.
     *
     * @throws TelegramExceptionInterface
     */
    public function delete(StickerSetName|string $name): void
    {
        $this->stickers->delete(StickerSetName::of($name));
    }

    private static function user(User|UserId|int $user): UserId
    {
        return match (true) {
            $user instanceof User => $user->id,
            is_int($user) => new UserId($user),
            default => $user,
        };
    }

    private static function file(StickerFile|FileId $sticker): FileId
    {
        return $sticker instanceof StickerFile ? $sticker->file->id : $sticker;
    }

    private static function title(string $title): string
    {
        if ($title === '' || mb_strlen($title) > 64) {
            throw new InvalidArgumentException('Sticker set title must be 1-64 characters.');
        }

        return $title;
    }
}
