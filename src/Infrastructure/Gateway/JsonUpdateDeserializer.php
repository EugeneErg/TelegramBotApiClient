<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use EugeneErg\TelegramBotApiClient\Application\Port\UpdateDeserializer;
use EugeneErg\TelegramBotApiClient\Domain\Update\Update;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\HydrationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound\UpdateMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\Update as RawUpdate;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Hydrator;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\NamedType;
use JsonException;

/**
 * @internal
 */
final readonly class JsonUpdateDeserializer implements UpdateDeserializer
{
    public function __construct(
        private Hydrator $hydrator,
        private UpdateMapper $updates,
    ) {}

    public function deserialize(string $json): Update
    {
        try {
            $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw HydrationException::invalidJson($exception);
        }

        $update = $this->hydrator->hydrate($data, new NamedType('Update'));

        // @infection-ignore-all the hydrator returns an Update or throws; the check is for the type system
        return $update instanceof RawUpdate
            ? $this->updates->update($update)
            : throw HydrationException::unexpectedValue('$', 'Update', $update);
    }
}
