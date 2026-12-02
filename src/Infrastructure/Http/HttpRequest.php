<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Http;

final readonly class HttpRequest
{
    /**
     * @param array<string, string> $headers
     * @param ?float $timeout minimal total timeout in seconds the request needs (e.g. for long polling)
     */
    public function __construct(
        public string $method,
        public string $url,
        public array $headers = [],
        public string $body = '',
        public ?float $timeout = null,
    ) {}
}
