<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Domain\Exception\ApiException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\HydrationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\InvalidResponseException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\SerializationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\ResponseParameters;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Hydrator;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Schema;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\NamedType;
use JsonException;
use Psr\Http\Message\ResponseInterface;

/**
 * Unwraps the {"ok": ..., "result": ...} envelope and builds the typed result or the API exception.
 *
 * @internal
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
    public function decode(string $method, ResponseInterface $response): mixed
    {
        $body = (string) $response->getBody();
        $statusCode = $response->getStatusCode();

        try {
            $data = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw InvalidResponseException::create($method, $statusCode, $body, $exception);
        }

        if (!is_array($data) || !is_bool($data['ok'] ?? null)) {
            throw InvalidResponseException::create($method, $statusCode, $body);
        }

        if ($data['ok'] === false) {
            throw $this->createApiException($method, $statusCode, $data);
        }

        if (!array_key_exists('result', $data)) {
            throw InvalidResponseException::create($method, $statusCode, $body);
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

        $parameters = $parameters instanceof ResponseParameters ? $parameters : null;

        return ApiException::fromResponse($method, $errorCode, $description, $parameters?->retryAfter, $parameters?->migrateToChatId);
    }
}
