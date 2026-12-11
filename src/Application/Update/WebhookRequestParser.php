<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Update;

use EugeneErg\TelegramBotApiClient\Application\Port\UpdateDeserializer;
use EugeneErg\TelegramBotApiClient\Domain\Update\Update;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSecret;
use EugeneErg\TelegramBotApiClient\Exception\InvalidWebhookRequestException;
use EugeneErg\TelegramBotApiClient\Exception\TelegramExceptionInterface;

/**
 * Turns an incoming webhook request into an update, checking the secret token if one was set.
 */
final readonly class WebhookRequestParser
{
    public const SECRET_TOKEN_HEADER = 'X-Telegram-Bot-Api-Secret-Token';

    /**
     * @internal created by Telegram; use Telegram::webhookParser()
     */
    public function __construct(
        private UpdateDeserializer $deserializer,
        private ?WebhookSecret $secret = null,
    ) {}

    /**
     * @throws InvalidWebhookRequestException when the secret token does not match
     * @throws TelegramExceptionInterface when the body is not a valid update
     */
    public function parse(string $body, ?string $secretTokenHeader = null): Update
    {
        if ($this->secret !== null && !$this->secret->matches($secretTokenHeader)) {
            throw InvalidWebhookRequestException::secretTokenMismatch();
        }

        return $this->deserializer->deserialize($body);
    }
}
