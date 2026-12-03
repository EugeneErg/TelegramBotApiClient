<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Serialization;

use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputFile;

/**
 * Collects files that must be uploaded as separate multipart/form-data parts.
 *
 * @internal
 */
final class AttachmentCollector
{
    private const ATTACH_PREFIX = 'attach://';
    private const NAME_PREFIX = 'attached_file_';

    /** @var array<string, InputFile> */
    private array $files = [];

    /** @var array<int, string> spl_object_id => part name, so the same file is uploaded once */
    private array $attached = [];

    /**
     * Registers a file passed directly as a method parameter.
     */
    public function add(string $field, InputFile $file): void
    {
        $this->files[$field] = $file;
    }

    /**
     * Registers a file nested in an object (e.g. InputMedia) and returns the "attach://<name>" reference.
     */
    public function attach(InputFile $file): string
    {
        $id = spl_object_id($file);

        if (!isset($this->attached[$id])) {
            $name = self::NAME_PREFIX . count($this->attached);
            $this->attached[$id] = $name;
            $this->files[$name] = $file;
        }

        return self::ATTACH_PREFIX . $this->attached[$id];
    }

    public function isEmpty(): bool
    {
        return $this->files === [];
    }

    /**
     * @return array<string, InputFile> part name => file
     */
    public function files(): array
    {
        return $this->files;
    }
}
