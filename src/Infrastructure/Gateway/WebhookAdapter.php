<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use EugeneErg\TelegramBotApiClient\Application\Port\WebhookGateway;
use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateType;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSettings;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookStatus;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound\UpdateMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\FileMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\Flag;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\DeleteWebhook;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetWebhookInfo;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SetWebhook;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;

/**
 * @internal
 */
final readonly class WebhookAdapter implements WebhookGateway
{
    public function __construct(
        private RawClientInterface $client,
        private UpdateMapper $updates,
        private FileMapper $files,
    ) {}

    public function register(WebhookSettings $settings): void
    {
        $this->client->call(new SetWebhook(
            $settings->url->value,
            $this->files->optionalUpload($settings->certificate),
            $settings->ipAddress,
            $settings->maxConnections,
            $settings->allowedUpdates === [] ? null : array_map(static fn(UpdateType $type): string => $type->value, $settings->allowedUpdates),
            Flag::orNull($settings->dropPendingUpdates),
            $settings->secret?->value,
        ));
    }

    public function unregister(bool $dropPendingUpdates): void
    {
        $this->client->call(new DeleteWebhook(Flag::orNull($dropPendingUpdates)));
    }

    public function status(): WebhookStatus
    {
        return $this->updates->webhookStatus($this->client->call(new GetWebhookInfo()));
    }
}
