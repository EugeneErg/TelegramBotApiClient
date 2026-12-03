<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Widget;

/**
 * A kind of widget query this version of the library does not know yet.
 */
final readonly class UnsupportedWidgetQueryKind implements WidgetQueryKind
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(public string $type, public array $data) {}
}
