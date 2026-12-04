<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Update\Update;

/**
 * @internal
 */
interface UpdateDeserializer
{
    /**
     * Converts the JSON body of a webhook request into an update.
     *
     * @throws TelegramExceptionInterface
     */
    public function deserialize(string $json): Update;
}
