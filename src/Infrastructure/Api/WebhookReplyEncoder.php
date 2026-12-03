<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\SerializationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use JsonException;

/**
 * Encodes a method call as the body of a webhook response, saving one HTTP request.
 * Telegram does not report the result of such a call; file uploads are not supported.
 *
 * @see https://core.telegram.org/bots/api#making-requests-when-getting-updates
 */
final readonly class WebhookReplyEncoder
{
    public const CONTENT_TYPE = 'application/json';

    /**
     * @internal get the encoder from Telegram::webhookReplyEncoder()
     */
    public function __construct(private Normalizer $normalizer) {}

    /**
     * @param MethodInterface<mixed> $method
     *
     * @throws SerializationException
     */
    public function encode(MethodInterface $method): string
    {
        $payload = ['method' => $method::getName()] + $this->normalizer->normalizeMethod($method, null);

        try {
            return json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
        } catch (JsonException $exception) {
            throw SerializationException::fromPrevious('Unable to encode webhook reply', $exception);
        }
    }
}
