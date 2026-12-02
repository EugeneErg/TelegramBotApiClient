<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Application\Port\UpdateDeserializerInterface;
use EugeneErg\TelegramBotApiClient\Domain\Type\Update;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\HydrationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Hydrator;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\NamedType;
use JsonException;

final readonly class JsonUpdateDeserializer implements UpdateDeserializerInterface
{
    public function __construct(private Hydrator $hydrator) {}

    public function deserialize(string $json): Update
    {
        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw HydrationException::invalidJson($exception);
        }

        $update = $this->hydrator->hydrate($data, new NamedType('Update'));

        if (!$update instanceof Update) {
            throw HydrationException::unexpectedValue('$', 'Update', $update);
        }

        return $update;
    }
}
