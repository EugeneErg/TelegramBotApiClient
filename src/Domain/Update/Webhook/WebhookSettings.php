<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update\Webhook;

use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateType;
use InvalidArgumentException;

final readonly class WebhookSettings
{
    public Url $url;

    /** @var list<UpdateType> */
    public array $allowedUpdates;

    /**
     * @param ?LocalFile $certificate public key certificate for self-signed certificates
     * @param ?string $ipAddress fixed IP address to send requests to instead of resolving the host
     * @param ?int $maxConnections simultaneous HTTPS connections, 1-100
     * @param list<UpdateType> $allowedUpdates kinds of updates to receive; empty keeps the previous setting
     * @param bool $dropPendingUpdates drop updates that have not been delivered yet
     */
    public function __construct(
        Url|string $url,
        public ?WebhookSecret $secret = null,
        public ?LocalFile $certificate = null,
        public ?string $ipAddress = null,
        public ?int $maxConnections = null,
        array $allowedUpdates = [],
        public bool $dropPendingUpdates = false,
    ) {
        $this->url = is_string($url) ? new Url($url) : $url;

        if (!$this->url->isHttps()) {
            throw new InvalidArgumentException('Webhook URL must use HTTPS.');
        }

        if ($maxConnections !== null && ($maxConnections < 1 || $maxConnections > 100)) {
            throw new InvalidArgumentException('Max connections must be 1-100.');
        }

        Elements::check($allowedUpdates, 'Allowed updates', UpdateType::class);
        $this->allowedUpdates = array_values($allowedUpdates);
    }
}
