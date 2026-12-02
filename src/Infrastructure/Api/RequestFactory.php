<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Domain\Method\GetUpdates;
use EugeneErg\TelegramBotApiClient\Domain\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\SerializationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\HttpRequest;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\MultipartFormData;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\AttachmentCollector;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use JsonException;
use RuntimeException;
use stdClass;

/**
 * Converts a method object into an HTTP request: JSON body, or multipart/form-data when files are uploaded.
 */
final readonly class RequestFactory
{
    /** Extra seconds on top of the long polling timeout before the HTTP request is aborted. */
    private const LONG_POLLING_MARGIN = 10.0;

    private const JSON_FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;

    public function __construct(
        private ApiEndpoint $endpoint,
        private Normalizer $normalizer,
    ) {}

    /**
     * @param MethodInterface<mixed> $method
     *
     * @throws SerializationException
     */
    public function create(MethodInterface $method): HttpRequest
    {
        $attachments = new AttachmentCollector();
        $parameters = $this->normalizer->normalizeMethod($method, $attachments);
        $url = $this->endpoint->methodUrl($method::getName());
        $timeout = $method instanceof GetUpdates && $method->timeout !== null
            ? $method->timeout + self::LONG_POLLING_MARGIN
            : null;

        if ($attachments->isEmpty()) {
            return new HttpRequest(
                'POST',
                $url,
                ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
                $this->encodeJson($parameters === [] ? new stdClass() : $parameters),
                $timeout,
            );
        }

        $fields = [];

        foreach ($parameters as $name => $value) {
            $fields[$name] = match (true) {
                is_string($value) => $value,
                is_bool($value) => $value ? 'true' : 'false',
                default => $this->encodeJson($value),
            };
        }

        $multipart = new MultipartFormData($fields, $attachments->files());

        try {
            $body = $multipart->body();
        } catch (RuntimeException $exception) {
            throw SerializationException::fromPrevious('Unable to read file for upload', $exception);
        }

        return new HttpRequest(
            'POST',
            $url,
            ['Content-Type' => $multipart->contentType(), 'Accept' => 'application/json'],
            $body,
            $timeout,
        );
    }

    private function encodeJson(mixed $value): string
    {
        try {
            return json_encode($value, self::JSON_FLAGS);
        } catch (JsonException $exception) {
            throw SerializationException::fromPrevious('Unable to encode parameters as JSON', $exception);
        }
    }
}
