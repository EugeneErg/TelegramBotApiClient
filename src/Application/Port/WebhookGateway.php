<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSettings;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookStatus;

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
