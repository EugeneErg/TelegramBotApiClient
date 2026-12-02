<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

use InvalidArgumentException;
use RuntimeException;

/**
 * Contents uploaded by the bot with multipart/form-data.
 */
final readonly class LocalFile implements FileSource
{
    /**
     * @param resource|null $stream
     */
    private function __construct(
        public string $filename,
        public ?string $mimeType,
        private ?string $path = null,
        private ?string $contents = null,
        private mixed $stream = null,
    ) {
        if ($filename === '' || strpbrk($filename, "\"\r\n\0") !== false) {
            throw new InvalidArgumentException('File name must be non-empty and must not contain quotes or line breaks.');
        }
    }

    public static function fromPath(string $path, ?string $filename = null, ?string $mimeType = null): self
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new InvalidArgumentException(sprintf('File "%s" does not exist or is not readable.', $path));
        }

        return new self($filename ?? basename($path), $mimeType, path: $path);
    }

    public static function fromContents(string $contents, string $filename, ?string $mimeType = null): self
    {
        return new self($filename, $mimeType, contents: $contents);
    }

    /**
     * @param resource $stream
     */
    public static function fromStream(mixed $stream, string $filename, ?string $mimeType = null): self
    {
        if (!is_resource($stream) || get_resource_type($stream) !== 'stream') {
            throw new InvalidArgumentException('A readable stream resource is expected.');
        }

        return new self($filename, $mimeType, stream: $stream);
    }

    /**
     * Reads the contents; a path is read at upload time, a seekable stream is rewound.
     */
    public function contents(): string
    {
        if ($this->contents !== null) {
            return $this->contents;
        }

        if ($this->path !== null) {
            $contents = @file_get_contents($this->path);

            return $contents !== false ? $contents : throw new RuntimeException(sprintf('Unable to read file "%s".', $this->path));
        }

        if (is_resource($this->stream)) {
            if (stream_get_meta_data($this->stream)['seekable']) {
                rewind($this->stream);
            }

            $contents = stream_get_contents($this->stream);

            if ($contents !== false) {
                return $contents;
            }
        }

        throw new RuntimeException(sprintf('Unable to read stream of file "%s".', $this->filename));
    }
}
