<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure;

use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Application\Update\WebhookRequestParser;
use EugeneErg\TelegramBotApiClient\Domain\ValueObject\BotToken;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\ApiEndpoint;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\HttpApiClient;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\HttpFileDownloader;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\JsonUpdateDeserializer;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\RequestFactory;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\ResponseDecoder;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\WebhookReplyEncoder;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\CurlHttpTransport;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\HttpTransportInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Hydrator;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Schema;

/**
 * Composition root: wires the default implementations together.
 * Use the constructors directly to replace any part (e.g. the HTTP transport).
 */
final class BotFactory
{
    private static ?Schema $schema = null;

    public static function create(
        BotToken|string $token,
        ?HttpTransportInterface $transport = null,
        string $baseUrl = ApiEndpoint::DEFAULT_BASE_URL,
        bool $testEnvironment = false,
        bool $allowLocalFiles = false,
    ): Bot {
        $token = is_string($token) ? BotToken::fromString($token) : $token;
        $transport ??= new CurlHttpTransport();
        $schema = self::schema();
        $endpoint = new ApiEndpoint($token, $baseUrl, $testEnvironment);
        $hydrator = new Hydrator($schema);

        return new Bot(
            new HttpApiClient(
                new RequestFactory($endpoint, new Normalizer($schema)),
                $transport,
                new ResponseDecoder($schema, $hydrator),
                $token,
            ),
            new HttpFileDownloader($endpoint, $transport, $allowLocalFiles),
        );
    }

    public static function createWebhookRequestParser(?string $secretToken = null): WebhookRequestParser
    {
        return new WebhookRequestParser(new JsonUpdateDeserializer(new Hydrator(self::schema())), $secretToken);
    }

    public static function createWebhookReplyEncoder(): WebhookReplyEncoder
    {
        return new WebhookReplyEncoder(new Normalizer(self::schema()));
    }

    private static function schema(): Schema
    {
        return self::$schema ??= Schema::bundled();
    }
}
