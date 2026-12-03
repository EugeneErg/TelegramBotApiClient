<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetQuery;

/**
 * A widget in a message sent by or via the bot sent a query.
 */
final readonly class WidgetQueryReceived implements UpdateEvent
{
    public function __construct(public WidgetQuery $query) {}
}
