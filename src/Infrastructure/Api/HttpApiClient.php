<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Application\Port\ApiClientInterface;
use EugeneErg\TelegramBotApiClient\Domain\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Domain\ValueObject\BotToken;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\TransportException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\HttpTransportInterface;

final readonly class HttpApiClient implements ApiClientInterface
{
    public function __construct(
        private RequestFactory $requestFactory,
        private HttpTransportInterface $transport,
        private ResponseDecoder $responseDecoder,
        private BotToken $token,
    ) {}

    public function call(MethodInterface $method): mixed
    {
        $request = $this->requestFactory->create($method);

        try {
            $response = $this->transport->send($request);
        } catch (TransportException $exception) {
            // The original exception is not chained on purpose: it may contain the URL with the token.
            throw new TransportException($this->token->redact($exception->getMessage()), (int) $exception->getCode());
        }

        return $this->responseDecoder->decode($method::getName(), $response);
    }
}
