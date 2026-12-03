<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\SerializationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\MultipartFormData;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\AttachmentCollector;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use JsonException;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use RuntimeException;
use stdClass;

/**
 * Builds a PSR-7 request for a method: a JSON body, or multipart/form-data when files are uploaded.
 *
 * @internal
 */
final readonly class RequestBuilder
{
    private const JSON_FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;

    public function __construct(
        private ApiEndpoint $endpoint,
        private Normalizer $normalizer,
        private RequestFactoryInterface $requestFactory,
        private StreamFactoryInterface $streamFactory,
    ) {}

    /**
     * @param MethodInterface<mixed> $method
     *
     * @throws SerializationException
     */
    public function build(MethodInterface $method): RequestInterface
    {
        $attachments = new AttachmentCollector();
        $parameters = $this->normalizer->normalizeMethod($method, $attachments);
        $request = $this->requestFactory
            ->createRequest('POST', $this->endpoint->methodUrl($method::getName()))
            ->withHeader('Accept', 'application/json');

        if ($attachments->isEmpty()) {
            return $request
                ->withHeader('Content-Type', 'application/json')
                ->withBody($this->streamFactory->createStream($this->encodeJson($parameters === [] ? new stdClass() : $parameters)));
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

        return $request
            ->withHeader('Content-Type', $multipart->contentType())
            ->withBody($this->streamFactory->createStream($body));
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
