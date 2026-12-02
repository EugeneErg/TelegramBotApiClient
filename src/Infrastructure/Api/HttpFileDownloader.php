<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Application\Port\FileDownloaderInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\TransportException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\HttpRequest;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\HttpTransportInterface;

/**
 * Downloads files from https://api.telegram.org/file/bot<token>/<file_path>.
 *
 * A self-hosted Bot API server started with --local returns absolute local paths;
 * reading them directly is allowed only when $allowLocalFiles is enabled.
 */
final readonly class HttpFileDownloader implements FileDownloaderInterface
{
    public function __construct(
        private ApiEndpoint $endpoint,
        private HttpTransportInterface $transport,
        private bool $allowLocalFiles = false,
    ) {}

    public function download(string $filePath): string
    {
        if ($this->allowLocalFiles && str_starts_with($filePath, '/')) {
            $contents = is_file($filePath) ? @file_get_contents($filePath) : false;

            if ($contents === false) {
                throw new TransportException(sprintf('Unable to read local file "%s".', $filePath));
            }

            return $contents;
        }

        try {
            $response = $this->transport->send(new HttpRequest('GET', $this->endpoint->fileUrl($filePath)));
        } catch (TransportException $exception) {
            throw new TransportException($this->endpoint->token->redact($exception->getMessage()), (int) $exception->getCode());
        }

        if (!$response->isSuccessful()) {
            throw new TransportException(sprintf('Unable to download file "%s": HTTP %d.', $filePath, $response->statusCode));
        }

        return $response->body;
    }
}
