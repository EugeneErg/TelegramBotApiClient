<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;

use EugeneErg\TelegramBotApiClient\Domain\File;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use InvalidArgumentException;

/**
 * @internal
 */
final readonly class FileMapper
{
    public function info(string $fileId, string $uniqueId, ?int $size = null): File\FileInfo
    {
        return new File\FileInfo(new File\FileId($fileId), new File\FileUniqueId($uniqueId), $size);
    }

    public function photoSize(W\PhotoSize $size): File\PhotoSize
    {
        return new File\PhotoSize($this->info($size->fileId, $size->fileUniqueId, $size->fileSize), $size->width, $size->height);
    }

    /**
     * @param list<W\PhotoSize> $sizes
     */
    public function photoSizes(array $sizes): File\PhotoSizes
    {
        return new File\PhotoSizes(...array_map($this->photoSize(...), $sizes));
    }

    public function animation(W\Animation $animation): File\AnimationFile
    {
        return new File\AnimationFile(
            new File\MediaFile($this->info($animation->fileId, $animation->fileUniqueId, $animation->fileSize), $animation->fileName, $animation->mimeType),
            $animation->width,
            $animation->height,
            Duration::seconds($animation->duration),
            $this->optionalPhotoSize($animation->thumbnail),
        );
    }

    public function audio(W\Audio $audio): File\AudioFile
    {
        return new File\AudioFile(
            new File\MediaFile($this->info($audio->fileId, $audio->fileUniqueId, $audio->fileSize), $audio->fileName, $audio->mimeType),
            Duration::seconds($audio->duration),
            $audio->performer,
            $audio->title,
            $this->optionalPhotoSize($audio->thumbnail),
        );
    }

    public function document(W\Document $document): File\DocumentFile
    {
        return new File\DocumentFile(
            new File\MediaFile($this->info($document->fileId, $document->fileUniqueId, $document->fileSize), $document->fileName, $document->mimeType),
            $this->optionalPhotoSize($document->thumbnail),
        );
    }

    public function video(W\Video $video): File\VideoFile
    {
        return new File\VideoFile(
            new File\MediaFile($this->info($video->fileId, $video->fileUniqueId, $video->fileSize), $video->fileName, $video->mimeType),
            $video->width,
            $video->height,
            Duration::seconds($video->duration),
            $this->optionalPhotoSize($video->thumbnail),
            $video->cover === null || $video->cover === [] ? null : $this->photoSizes($video->cover),
            $video->startTimestamp === null ? null : Duration::seconds($video->startTimestamp),
            array_map(
                fn(W\VideoQuality $quality): File\VideoQuality => new File\VideoQuality(
                    $this->info($quality->fileId, $quality->fileUniqueId, $quality->fileSize),
                    $quality->width,
                    $quality->height,
                    $quality->codec,
                ),
                $video->qualities ?? [],
            ),
        );
    }

    public function livePhoto(W\LivePhoto $live): File\LivePhotoFile
    {
        return new File\LivePhotoFile(
            new File\MediaFile($this->info($live->fileId, $live->fileUniqueId, $live->fileSize), null, $live->mimeType),
            $live->width,
            $live->height,
            Duration::seconds($live->duration),
            $live->photo === null || $live->photo === [] ? null : $this->photoSizes($live->photo),
        );
    }

    public function voice(W\Voice $voice): File\VoiceFile
    {
        return new File\VoiceFile($this->info($voice->fileId, $voice->fileUniqueId, $voice->fileSize), Duration::seconds($voice->duration), $voice->mimeType);
    }

    public function videoNote(W\VideoNote $note): File\VideoNoteFile
    {
        return new File\VideoNoteFile(
            $this->info($note->fileId, $note->fileUniqueId, $note->fileSize),
            $note->length,
            Duration::seconds($note->duration),
            $this->optionalPhotoSize($note->thumbnail),
        );
    }

    public function sticker(W\Sticker $sticker): File\StickerFile
    {
        $kind = File\StickerKind::tryFrom($sticker->type)
            ?? throw new InvalidArgumentException(sprintf('Unknown sticker type "%s".', $sticker->type));

        return new File\StickerFile(
            $this->info($sticker->fileId, $sticker->fileUniqueId, $sticker->fileSize),
            $kind,
            match (true) {
                $sticker->isVideo => File\StickerFormat::Video,
                $sticker->isAnimated => File\StickerFormat::Animated,
                default => File\StickerFormat::Static,
            },
            $sticker->width,
            $sticker->height,
            $sticker->emoji,
            $sticker->setName,
            $this->optionalPhotoSize($sticker->thumbnail),
            $sticker->premiumAnimation === null ? null : $this->info($sticker->premiumAnimation->fileId, $sticker->premiumAnimation->fileUniqueId, $sticker->premiumAnimation->fileSize),
            $sticker->maskPosition === null ? null : new File\MaskPosition(
                $sticker->maskPosition->point,
                $sticker->maskPosition->xShift,
                $sticker->maskPosition->yShift,
                $sticker->maskPosition->scale,
            ),
            $sticker->customEmojiId === null ? null : new CustomEmojiId($sticker->customEmojiId),
            $sticker->needsRepainting ?? false,
        );
    }

    public function stored(W\File $file): File\StoredFile
    {
        return new File\StoredFile($this->info($file->fileId, $file->fileUniqueId, $file->fileSize), $file->filePath);
    }

    private function optionalPhotoSize(?W\PhotoSize $size): ?File\PhotoSize
    {
        return $size === null ? null : $this->photoSize($size);
    }
}
