<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Serialization;

use BackedEnum;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\SerializationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InputFile;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\UnknownVariantInterface;

/**
 * Converts method objects and domain objects into JSON-compatible arrays with Bot API field names.
 *
 * Null values are omitted. Files are moved to the attachment collector; without a collector
 * (e.g. in a webhook reply) files are not allowed.
 *
 * @internal
 */
final readonly class Normalizer
{
    public function __construct(private Schema $schema) {}

    /**
     * @param MethodInterface<mixed> $method
     *
     * @throws SerializationException
     *
     * @return array<string, mixed>
     */
    public function normalizeMethod(MethodInterface $method, ?AttachmentCollector $attachments): array
    {
        $name = $method::getName();

        if (!$this->schema->hasMethod($name)) {
            throw SerializationException::unknownMethod($name);
        }

        $values = get_object_vars($method);
        $result = [];

        foreach ($this->schema->methodParameters($name) as $parameter) {
            $value = $values[$parameter->property] ?? null;

            if ($value === null) {
                continue;
            }

            if ($value instanceof InputFile && $attachments !== null) {
                $attachments->add($parameter->wireName, $value);

                continue;
            }

            $result[$parameter->wireName] = $this->normalize($value, $attachments, $parameter->wireName);
        }

        return $result;
    }

    /**
     * @throws SerializationException
     */
    public function normalize(mixed $value, ?AttachmentCollector $attachments, string $path = '$'): mixed
    {
        if ($value === null || is_scalar($value)) {
            return $value;
        }

        if (is_array($value)) {
            $result = [];

            foreach ($value as $key => $item) {
                $result[$key] = $this->normalize($item, $attachments, $path . '[' . $key . ']');
            }

            return $result;
        }

        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if ($value instanceof InputFile) {
            if ($attachments === null) {
                throw SerializationException::filesNotAllowed($path);
            }

            return $attachments->attach($value);
        }

        if ($value instanceof UnknownVariantInterface) {
            return $value->getData();
        }

        if (is_object($value)) {
            return $this->normalizeObject($value, $attachments, $path);
        }

        throw SerializationException::unsupportedValue($path, $value);
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeObject(object $object, ?AttachmentCollector $attachments, string $path): array
    {
        $name = $this->schema->typeNameOf($object) ?? throw SerializationException::unsupportedValue($path, $object);
        $values = get_object_vars($object);
        $result = $this->schema->constants($name);

        foreach ($this->schema->fields($name) as $field) {
            $value = $values[$field->property] ?? null;

            if ($value !== null) {
                $result[$field->wireName] = $this->normalize($value, $attachments, $path . '.' . $field->wireName);
            }
        }

        return $result;
    }
}
