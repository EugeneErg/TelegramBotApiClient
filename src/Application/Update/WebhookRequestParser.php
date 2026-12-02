<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Update;

use EugeneErg\TelegramBotApiClient\Application\Exception\InvalidWebhookRequestException;
use EugeneErg\TelegramBotApiClient\Application\Port\UpdateDeserializerInterface;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Type\Update;

/**
 * Turns an incoming webhook HTTP request into an Update.
 *
 * When the webhook was registered with secret_token, Telegram sends it back in the
 * X-Telegram-Bot-Api-Secret-Token header; requests without the right header are rejected.
 */
final readonly class WebhookRequestParser
{
    public const SECRET_TOKEN_HEADER = 'X-Telegram-Bot-Api-Secret-Token';

    public function __construct(
        private UpdateDeserializerInterface $deserializer,
        private ?string $secretToken = null,
    ) {}

    /**
     * @throws InvalidWebhookRequestException when the secret token does not match
     * @throws TelegramExceptionInterface when the body is not a valid Update
     */
    public function parse(string $body, ?string $secretTokenHeader = null): Update
    {
        if ($this->secretToken !== null
            && ($secretTokenHeader === null || !hash_equals($this->secretToken, $secretTokenHeader))
        ) {
            throw InvalidWebhookRequestException::secretTokenMismatch();
        }

        return $this->deserializer->deserialize($body);
    }
}
