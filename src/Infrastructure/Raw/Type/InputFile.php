<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type;

use Closure;
use InvalidArgumentException;
use RuntimeException;

/**
 * Contents of a file to be uploaded with multipart/form-data.
 *
 * To reuse a file that is already stored on the Telegram servers or to let Telegram download it by URL,
 * pass the file_id or the URL as a plain string instead.
 *
 * @see https://core.telegram.org/bots/api#inputfile
 */
final readonly class InputFile
{
    /**
     * @param resource|null $stream
     */
    private function __construct(
        private string $filename,
        private ?string $mimeType,
        private ?string $path = null,
        private ?string $contents = null,
        private mixed $stream = null,
        /** @var (Closure(): string)|null */
        private ?Closure $reader = null,
    ) {}

    /**
     * @param Closure(): string $reader called when the request body is built
     */
    public static function lazy(Closure $reader, string $filename, ?string $mimeType = null): self
    {
        self::assertFilename($filename);

        return new self($filename, $mimeType, reader: $reader);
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
        self::assertFilename($filename);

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

        self::assertFilename($filename);

        return new self($filename, $mimeType, stream: $stream);
    }

    public function filename(): string
    {
        return $this->filename;
    }

    public function mimeType(): string
    {
        return $this->mimeType ?? 'application/octet-stream';
    }

    public function contents(): string
    {
        if ($this->contents !== null) {
            return $this->contents;
        }

        if ($this->reader !== null) {
            return ($this->reader)();
        }

        if ($this->path !== null) {
            $contents = @file_get_contents($this->path);

            if ($contents === false) {
                throw new RuntimeException(sprintf('Unable to read file "%s".', $this->path));
            }

            return $contents;
        }

        if (is_resource($this->stream)) {
            $metadata = stream_get_meta_data($this->stream);

            if ($metadata['seekable']) {
                rewind($this->stream);
            }

            $contents = stream_get_contents($this->stream);

            if ($contents !== false) {
                return $contents;
            }
        }

        throw new RuntimeException(sprintf('Unable to read stream of file "%s".', $this->filename));
    }

    private static function assertFilename(string $filename): void
    {
        if ($filename === '' || strpbrk($filename, "\"\r\n\0") !== false) {
            throw new InvalidArgumentException('File name must be non-empty and must not contain quotes or line breaks.');
        }
    }
}
