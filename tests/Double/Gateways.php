<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Double;

use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Domain\ValueObject\BotToken;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\ApiEndpoint;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\FileDownloader;
use EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;
use Nyholm\Psr7\Factory\Psr17Factory;

/**
 * The domain-level bot wired to a fake raw client.
 */
final class Gateways
{
    public static function bot(FakeRawClient $client, ?FakeHttpClient $http = null): Bot
    {
        $users = new Outbound\UserMapper();
        $texts = new Outbound\TextMapper($users);

        return new Bot(
            new Gateway\BotAdapter($client, new Inbound\UserMapper()),
            new Gateway\MessageAdapter($client, Mappers::messages(), Mappers::sendMethods(), $users, $texts, Mappers::outKeyboards()),
            new Gateway\CallbackAdapter($client),
            new Gateway\FileAdapter(
                $client,
                new FileDownloader(new ApiEndpoint(BotToken::fromString(Fixtures::TOKEN)), $http ?? new FakeHttpClient(), new Psr17Factory()),
                new Inbound\FileMapper(),
            ),
            new Gateway\WebhookAdapter($client, Mappers::updates(), new Outbound\FileMapper()),
        );
    }
}
