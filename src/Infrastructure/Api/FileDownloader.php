<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\DownloadFailedException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\TransportException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;

/**
 * Downloads files from https://api.telegram.org/file/bot<token>/<file_path>.
 *
 * A self-hosted Bot API server started with --local returns absolute local paths;
 * reading them directly is allowed only when $allowLocalFiles is enabled.
 *
 * @internal
 */
final readonly class FileDownloader
{
    public function __construct(
        private ApiEndpoint $endpoint,
        private ClientInterface $httpClient,
        private RequestFactoryInterface $requestFactory,
        private bool $allowLocalFiles = false,
    ) {}

    /**
     * @throws TransportException
     */
    public function download(string $filePath): string
    {
        if ($this->allowLocalFiles && str_starts_with($filePath, '/')) {
            $contents = is_file($filePath) ? @file_get_contents($filePath) : false;

            return $contents !== false ? $contents : throw new DownloadFailedException(sprintf('Unable to read local file "%s".', $filePath));
        }

        try {
            $response = $this->httpClient->sendRequest(
                $this->requestFactory->createRequest('GET', $this->endpoint->fileUrl($filePath)),
            );
        } catch (ClientExceptionInterface $exception) {
            throw TransportException::fromClient($exception, $this->endpoint->token->redact($exception->getMessage()));
        }

        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            throw new DownloadFailedException(sprintf('Unable to download file "%s": HTTP %d.', $filePath, $response->getStatusCode()));
        }

        return (string) $response->getBody();
    }
}
