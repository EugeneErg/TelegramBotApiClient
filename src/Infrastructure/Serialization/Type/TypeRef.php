<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type;

/**
 * Wire-level type of a field or of a method result, e.g. "int", "list<PhotoSize>" or "int|string".
 *
 * @internal
 */
interface TypeRef
{
    /**
     * The type expression as accepted by {@see TypeParser}.
     */
    public function describe(): string;
}
