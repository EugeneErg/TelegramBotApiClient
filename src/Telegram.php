<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient;

use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Application\Port\Sleeper;
use EugeneErg\TelegramBotApiClient\Application\Update\LongPolling;
use EugeneErg\TelegramBotApiClient\Application\Update\WebhookRequestParser;
use EugeneErg\TelegramBotApiClient\Application\WebApp\InitDataValidator;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateType;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSecret;
use EugeneErg\TelegramBotApiClient\Domain\ValueObject\BotToken;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\ApiEndpoint;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\FileDownloader;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\HttpRawClient;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\RequestBuilder;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\ResponseDecoder;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\RetryingRawClient;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\WebhookReplyEncoder;
use EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\CurlHttpClient;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Mappers;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawApi;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Hydrator;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Schema;
use EugeneErg\TelegramBotApiClient\Infrastructure\SystemSleeper;
use Http\Discovery\Psr17FactoryDiscovery;
use Http\Discovery\Psr18ClientDiscovery;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Entry point and composition root: wires the default implementations together.
 *
 *     $telegram = Telegram::create($token);
 *     $telegram->bot()->send(TextMessage::plain('Hi'), new ChatId(42));
 *
 * Every dependency can be replaced: pass your PSR-18 client, PSR-17 factories, PSR-3 logger.
 */
final class Telegram
{
    private ?Bot $bot = null;

    private ?RawApi $raw = null;

    private function __construct(
        private readonly RawClientInterface $client,
        private readonly FileDownloader $downloader,
        private readonly Schema $schema,
        private readonly Sleeper $sleeper,
        private readonly Mappers $mappers,
        private readonly BotToken $token,
    ) {}

    /**
     * @param ?ClientInterface $httpClient any PSR-18 client; the bundled cURL client by default.
     *                                     Its timeout must be longer than the long polling timeout.
     * @param string $baseUrl a self-hosted Bot API server, if any
     * @param bool $testEnvironment use the Telegram test environment
     * @param bool $allowLocalFiles read files by absolute path (self-hosted server started with --local)
     * @param int<1, max> $maxAttempts attempts for requests that are safe to repeat: a 429 for any method,
     *                                 5xx and network errors for reading methods. 1 (the default) never repeats
     *                                 and never sleeps: the exception says what happened and the application decides
     */
    public static function create(
        BotToken|string $token,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
        LoggerInterface $logger = new NullLogger(),
        string $baseUrl = ApiEndpoint::DEFAULT_BASE_URL,
        bool $testEnvironment = false,
        bool $allowLocalFiles = false,
        int $maxAttempts = 1,
        Sleeper $sleeper = new SystemSleeper(),
    ): self {
        $token = is_string($token) ? BotToken::fromString($token) : $token;
        $requestFactory ??= Psr17FactoryDiscovery::findRequestFactory();
        $streamFactory ??= Psr17FactoryDiscovery::findStreamFactory();
        $httpClient ??= extension_loaded('curl')
            ? new CurlHttpClient(Psr17FactoryDiscovery::findResponseFactory(), $streamFactory)
            : Psr18ClientDiscovery::find();

        $schema = Schema::bundled();
        $endpoint = new ApiEndpoint($token, $baseUrl, $testEnvironment);
        $client = new RetryingRawClient(
            new HttpRawClient(
                new RequestBuilder($endpoint, new Normalizer($schema), $requestFactory, $streamFactory),
                $httpClient,
                new ResponseDecoder($schema, new Hydrator($schema)),
                $token,
                $logger,
            ),
            $sleeper,
            $maxAttempts,
            $logger,
        );

        return new self($client, new FileDownloader($endpoint, $httpClient, $requestFactory, $allowLocalFiles), $schema, $sleeper, new Mappers($schema), $token);
    }

    /**
     * Checks Mini App launch data (Telegram.WebApp.initData) with this bot's token.
     */
    public function initDataValidator(): InitDataValidator
    {
        return InitDataValidator::forBot($this->token);
    }

    /**
     * The bot, with the domain model.
     */
    public function bot(): Bot
    {
        if ($this->bot === null) {
            $mappers = $this->mappers;

            $this->bot = new Bot(
                new Gateway\BotAdapter($this->client, $mappers->users()),
                new Gateway\MessageAdapter(
                    $this->client,
                    $mappers->messages(),
                    $mappers->sendMethods(),
                    $mappers->outUsers(),
                    $mappers->outTexts(),
                    $mappers->outKeyboards(),
                    $mappers->polls(),
                    $mappers->outReactions(),
                ),
                new Gateway\CallbackAdapter($this->client),
                new Gateway\FileAdapter($this->client, $this->downloader, $mappers->files()),
                new Gateway\WebhookAdapter($this->client, $mappers->updates(), $mappers->outFiles()),
                new Gateway\PaymentAdapter($this->client, $mappers->invoices()),
                new Gateway\InlineAdapter($this->client, $mappers->outInline(), $mappers->inline()),
                new Gateway\ChatAdapter($this->client, $mappers->chats(), $mappers->outChats(), $mappers->outUsers(), $mappers->outFiles()),
                new Gateway\MemberAdapter($this->client, $mappers->chats(), $mappers->outChats(), $mappers->outUsers()),
                new Gateway\BotSettingsAdapter($this->client, $mappers->outChats(), $mappers->outUsers(), $mappers->outFiles()),
                new Gateway\ForumAdapter($this->client, $mappers->outUsers(), $mappers->files()),
                new Gateway\BusinessAdapter($this->client, $mappers->business(), $mappers->outFiles(), $mappers->gifts(), $mappers->outStories(), $mappers->users()),
                new Gateway\StickerAdapter($this->client, $mappers->files(), $mappers->outFiles()),
                new Gateway\GameAdapter($this->client, $mappers->messages(), $mappers->users()),
                new Gateway\GiftAdapter($this->client, $mappers->gifts(), $mappers->outUsers(), $mappers->outTexts()),
                new Gateway\StarAdapter($this->client, $mappers->stars()),
                new Gateway\UserAdapter($this->client, $mappers->files(), $mappers->boosts(), $mappers->outUsers(), $mappers->outTexts(), $mappers->outKeyboards(), $mappers->messages()),
                new Gateway\WidgetAdapter($this->client, $mappers->outUsers()),
                new Gateway\ManagedBotAdapter($this->client, $mappers->users()),
            );
        }

        return $this->bot;
    }

    /**
     * Every Bot API method with wire-level types, for what the domain model does not cover yet.
     */
    public function raw(): RawApi
    {
        return $this->raw ??= new RawApi($this->client);
    }

    /**
     * @param list<UpdateType> $allowedUpdates
     */
    public function longPolling(?Duration $timeout = null, array $allowedUpdates = []): LongPolling
    {
        return new LongPolling($this->updateAdapter(), $this->sleeper, $timeout, allowedUpdates: $allowedUpdates);
    }

    public function webhookParser(?WebhookSecret $secret = null): WebhookRequestParser
    {
        return new WebhookRequestParser(
            new Gateway\JsonUpdateDeserializer(new Hydrator($this->schema), $this->mappers->updates()),
            $secret,
        );
    }

    public function webhookReplyEncoder(): WebhookReplyEncoder
    {
        return new WebhookReplyEncoder(new Normalizer($this->schema));
    }

    private function updateAdapter(): Gateway\UpdateAdapter
    {
        return new Gateway\UpdateAdapter($this->client, $this->mappers->updates());
    }
}
