<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Domain\ValueObject\BotToken;
use InvalidArgumentException;

/**
 * Builds Bot API URLs. Supports a self-hosted Bot API server and the test environment.
 *
 * @internal
 */
final readonly class ApiEndpoint
{
    public const DEFAULT_BASE_URL = 'https://api.telegram.org';

    public string $baseUrl;

    public function __construct(
        public BotToken $token,
        string $baseUrl = self::DEFAULT_BASE_URL,
        public bool $testEnvironment = false,
    ) {
        $baseUrl = rtrim($baseUrl, '/');

        if (preg_match('~^https?://[^/?#\s]+(/[^?#\s]*)?$~iD', $baseUrl) !== 1) {
            throw new InvalidArgumentException('Base URL must be an absolute http(s) URL without query string.');
        }

        $this->baseUrl = $baseUrl;
    }

    public function methodUrl(string $method): string
    {
        return $this->baseUrl . '/bot' . $this->token->value() . $this->environmentSuffix() . '/' . rawurlencode($method);
    }

    public function fileUrl(string $filePath): string
    {
        $segments = array_map(rawurlencode(...), explode('/', ltrim($filePath, '/')));

        return $this->baseUrl . '/file/bot' . $this->token->value() . $this->environmentSuffix() . '/' . implode('/', $segments);
    }

    private function environmentSuffix(): string
    {
        return $this->testEnvironment ? '/test' : '';
    }
}
