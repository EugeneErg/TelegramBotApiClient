<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Domain\Exception\ApiException;
use EugeneErg\TelegramBotApiClient\Domain\Type\ResponseParameters;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\HydrationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\InvalidResponseException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\SerializationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\HttpResponse;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Hydrator;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Schema;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\NamedType;
use JsonException;

/**
 * Unwraps the {"ok": ..., "result": ...} envelope and builds the typed result or the API exception.
 */
final readonly class ResponseDecoder
{
    public function __construct(
        private Schema $schema,
        private Hydrator $hydrator,
    ) {}

    /**
     * @throws ApiException
     * @throws InvalidResponseException
     * @throws HydrationException
     */
    public function decode(string $method, HttpResponse $response): mixed
    {
        try {
            $data = json_decode($response->body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw InvalidResponseException::create($method, $response->statusCode, $response->body, $exception);
        }

        if (!is_array($data) || !is_bool($data['ok'] ?? null)) {
            throw InvalidResponseException::create($method, $response->statusCode, $response->body);
        }

        if ($data['ok'] === false) {
            throw $this->createApiException($method, $response->statusCode, $data);
        }

        if (!array_key_exists('result', $data)) {
            throw InvalidResponseException::create($method, $response->statusCode, $response->body);
        }

        $type = $this->schema->methodResult($method) ?? throw SerializationException::unknownMethod($method);

        return $this->hydrator->hydrate($data['result'], $type, '$.result');
    }

    /**
     * @param array<mixed> $data
     */
    private function createApiException(string $method, int $statusCode, array $data): ApiException
    {
        $errorCode = is_int($data['error_code'] ?? null) ? $data['error_code'] : $statusCode;
        $description = is_string($data['description'] ?? null) ? $data['description'] : 'Unknown error';
        $parameters = null;

        if (is_array($data['parameters'] ?? null)) {
            try {
                $parameters = $this->hydrator->hydrate($data['parameters'], new NamedType('ResponseParameters'), '$.parameters');
            } catch (HydrationException) {
                $parameters = null;
            }
        }

        return ApiException::fromResponse(
            $method,
            $errorCode,
            $description,
            $parameters instanceof ResponseParameters ? $parameters : null,
        );
    }
}
