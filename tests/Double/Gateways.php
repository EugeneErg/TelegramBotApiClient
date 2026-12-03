<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Double;

use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Domain\ValueObject\BotToken;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\ApiEndpoint;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\FileDownloader;
use EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;
use Nyholm\Psr7\Factory\Psr17Factory;

/**
 * The domain-level bot wired to a fake raw client.
 */
final class Gateways
{
    public static function bot(FakeRawClient $client, ?FakeHttpClient $http = null): Bot
    {
        $mappers = Mappers::graph();

        return new Bot(
            new Gateway\BotAdapter($client, $mappers->users()),
            new Gateway\MessageAdapter($client, $mappers->messages(), $mappers->sendMethods(), $mappers->outUsers(), $mappers->outTexts(), $mappers->outKeyboards(), $mappers->polls(), $mappers->outReactions()),
            new Gateway\CallbackAdapter($client),
            new Gateway\FileAdapter(
                $client,
                new FileDownloader(new ApiEndpoint(BotToken::fromString(Fixtures::TOKEN)), $http ?? new FakeHttpClient(), new Psr17Factory()),
                $mappers->files(),
            ),
            new Gateway\WebhookAdapter($client, $mappers->updates(), $mappers->outFiles()),
            new Gateway\PaymentAdapter($client, $mappers->invoices()),
            new Gateway\InlineAdapter($client, $mappers->outInline(), $mappers->inline()),
            new Gateway\ChatAdapter($client, $mappers->chats(), $mappers->outChats(), $mappers->outUsers(), $mappers->outFiles()),
            new Gateway\MemberAdapter($client, $mappers->chats(), $mappers->outChats(), $mappers->outUsers()),
            new Gateway\BotSettingsAdapter($client, $mappers->outChats(), $mappers->outUsers(), $mappers->outFiles()),
            new Gateway\ForumAdapter($client, $mappers->outUsers(), $mappers->files()),
            new Gateway\BusinessAdapter($client, $mappers->business(), $mappers->outFiles(), $mappers->gifts(), $mappers->outStories(), $mappers->users()),
            new Gateway\StickerAdapter($client, $mappers->files(), $mappers->outFiles()),
            new Gateway\GameAdapter($client, $mappers->messages(), $mappers->users()),
            new Gateway\GiftAdapter($client, $mappers->gifts(), $mappers->outUsers(), $mappers->outTexts()),
            new Gateway\StarAdapter($client, $mappers->stars()),
            new Gateway\UserAdapter($client, $mappers->files(), $mappers->boosts(), $mappers->outUsers(), $mappers->outTexts(), $mappers->outKeyboards(), $mappers->messages()),
            new Gateway\WidgetAdapter($client, $mappers->outUsers()),
            new Gateway\ManagedBotAdapter($client, $mappers->users()),
        );
    }
}
