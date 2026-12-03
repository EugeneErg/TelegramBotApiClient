<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Http;

use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputFile;

/**
 * multipart/form-data body (RFC 7578).
 *
 * @internal
 */
final readonly class MultipartFormData
{
    private const EOL = "\r\n";

    public string $boundary;

    /**
     * @param array<string, string> $fields
     * @param array<string, InputFile> $files
     */
    public function __construct(
        private array $fields,
        private array $files,
        ?string $boundary = null,
    ) {
        $this->boundary = $boundary ?? '----TelegramBotApiClient' . bin2hex(random_bytes(16));
    }

    public function contentType(): string
    {
        return 'multipart/form-data; boundary=' . $this->boundary;
    }

    public function body(): string
    {
        $body = '';

        foreach ($this->fields as $name => $value) {
            $body .= '--' . $this->boundary . self::EOL
                . 'Content-Disposition: form-data; name="' . $this->escape($name) . '"' . self::EOL
                . self::EOL
                . $value . self::EOL;
        }

        foreach ($this->files as $name => $file) {
            $body .= '--' . $this->boundary . self::EOL
                . 'Content-Disposition: form-data; name="' . $this->escape($name) . '"; filename="' . $this->escape($file->filename()) . '"' . self::EOL
                . 'Content-Type: ' . $file->mimeType() . self::EOL
                . self::EOL
                . $file->contents() . self::EOL;
        }

        return $body . '--' . $this->boundary . '--' . self::EOL;
    }

    private function escape(string $value): string
    {
        return str_replace(['\\', '"', "\r", "\n"], ['\\\\', '%22', '%0D', '%0A'], $value);
    }
}
