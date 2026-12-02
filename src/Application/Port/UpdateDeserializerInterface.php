<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Type\Update;

interface UpdateDeserializerInterface
{
    /**
     * Converts a raw JSON-serialized Update (e.g. a webhook request body) into the domain object.
     *
     * @throws TelegramExceptionInterface
     */
    public function deserialize(string $json): Update;
}
