<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type;

/**
 * @internal
 */
final readonly class ListType implements TypeRef
{
    public function __construct(public TypeRef $itemType) {}

    public function describe(): string
    {
        return 'list<' . $this->itemType->describe() . '>';
    }
}
