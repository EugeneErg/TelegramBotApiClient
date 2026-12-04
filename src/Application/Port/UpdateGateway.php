<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Update\Update;
use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateId;
use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateType;

/**
 * @internal
 */
interface UpdateGateway
{
    /**
     * Long polling: waits up to $timeout for updates with identifiers >= $offset.
     * Passing an offset confirms all updates with smaller identifiers.
     *
     * @param int<1, 100> $limit
     * @param list<UpdateType> $allowedUpdates empty keeps the previous setting
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<Update>
     */
    public function fetch(?UpdateId $offset, int $limit, Duration $timeout, array $allowedUpdates): array;
}
