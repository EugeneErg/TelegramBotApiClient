<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update\Webhook;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateType;

/**
 * Current webhook state (result of getWebhookInfo). Without a webhook the URL is null.
 */
final readonly class WebhookStatus
{
    /**
     * @param list<UpdateType> $allowedUpdates
     */
    public function __construct(
        public ?Url $url,
        public bool $hasCustomCertificate,
        public int $pendingUpdateCount,
        public ?string $ipAddress = null,
        public ?DateTimeImmutable $lastErrorAt = null,
        public ?string $lastErrorMessage = null,
        public ?DateTimeImmutable $lastSynchronizationErrorAt = null,
        public ?int $maxConnections = null,
        public array $allowedUpdates = [],
    ) {
        Elements::check($allowedUpdates, 'Webhook status allowed updates', UpdateType::class);
    }

    public function isSet(): bool
    {
        return $this->url !== null;
    }
}
