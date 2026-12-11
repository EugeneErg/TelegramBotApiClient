<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSettings;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookStatus;
use EugeneErg\TelegramBotApiClient\Exception\TelegramExceptionInterface;

/**
 * @internal
 */
interface WebhookGateway
{
    /**
     * @throws TelegramExceptionInterface
     */
    public function register(WebhookSettings $settings): void;

    /**
     * @throws TelegramExceptionInterface
     */
    public function unregister(bool $dropPendingUpdates): void;

    /**
     * @throws TelegramExceptionInterface
     */
    public function status(): WebhookStatus;
}
