<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;

use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\FileSource;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\File\RemoteFile;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputFile;
use LogicException;

/**
 * @internal
 */
final readonly class FileMapper
{
    public function source(FileSource $source): InputFile|string
    {
        return match (true) {
            $source instanceof FileId => $source->value,
            $source instanceof RemoteFile => $source->url->value,
            $source instanceof LocalFile => $this->upload($source),
            default => throw new LogicException(sprintf('Unsupported file source %s.', $source::class)),
        };
    }

    public function upload(LocalFile $file): InputFile
    {
        return InputFile::lazy($file->contents(...), $file->filename, $file->mimeType);
    }

    public function optionalUpload(?LocalFile $file): ?InputFile
    {
        return $file === null ? null : $this->upload($file);
    }
}
