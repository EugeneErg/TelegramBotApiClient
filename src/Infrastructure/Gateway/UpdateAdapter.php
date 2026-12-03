<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use EugeneErg\TelegramBotApiClient\Application\Port\UpdateGateway;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Update\Update;
use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateId;
use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound\UpdateMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetUpdates;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\Update as RawUpdate;

/**
 * @internal
 */
final readonly class UpdateAdapter implements UpdateGateway
{
    public function __construct(
        private RawClientInterface $client,
        private UpdateMapper $updates,
    ) {}

    public function fetch(?UpdateId $offset, int $limit, Duration $timeout, array $allowedUpdates): array
    {
        $updates = $this->client->call(new GetUpdates(
            $offset?->value,
            $limit,
            $timeout->seconds,
            $allowedUpdates === [] ? null : array_map(static fn(UpdateType $type): string => $type->value, $allowedUpdates),
        ));

        return array_map(fn(RawUpdate $update): Update => $this->updates->update($update), $updates);
    }
}
