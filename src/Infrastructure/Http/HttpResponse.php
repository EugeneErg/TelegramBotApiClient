<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Http;

final readonly class HttpResponse
{
    /**
     * @param array<string, string> $headers lower-cased header name => value
     */
    public function __construct(
        public int $statusCode,
        public string $body,
        public array $headers = [],
    ) {}

    public function isSuccessful(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }
}
