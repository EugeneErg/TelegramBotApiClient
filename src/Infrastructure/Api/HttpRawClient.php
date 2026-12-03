<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Domain\Exception\ApiException;
use EugeneErg\TelegramBotApiClient\Domain\ValueObject\BotToken;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\TransportException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Calls Bot API methods over any PSR-18 client.
 *
 * @internal
 */
final readonly class HttpRawClient implements RawClientInterface
{
    public function __construct(
        private RequestBuilder $requestBuilder,
        private ClientInterface $httpClient,
        private ResponseDecoder $responseDecoder,
        private BotToken $token,
        private LoggerInterface $logger = new NullLogger(),
    ) {}

    public function call(MethodInterface $method): mixed
    {
        $name = $method::getName();
        $request = $this->requestBuilder->build($method);
        $startedAt = hrtime(true);

        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $exception) {
            // Not chained on purpose: the original exception may carry the URL with the token.
            $message = $this->token->redact($exception->getMessage());
            $this->logger->error('Telegram API request failed: {error}', ['method' => $name, 'error' => $message]);

            throw TransportException::fromClient($exception, $message);
        }

        $context = ['method' => $name, 'status' => $response->getStatusCode(), 'duration_ms' => intdiv(hrtime(true) - $startedAt, 1_000_000)];

        try {
            $result = $this->responseDecoder->decode($name, $response);
        } catch (ApiException $exception) {
            $this->logger->warning('Telegram API error {error_code}: {description}', $context + [
                'error_code' => $exception->getErrorCode(),
                'description' => $exception->getDescription(),
            ]);

            throw $exception;
        }

        $this->logger->debug('Telegram API call {method} succeeded', $context);

        return $result;
    }
}
