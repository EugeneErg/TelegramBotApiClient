<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetQuery;

/**
 * A shared widget of the bot in a forwarded message sent a query; $query->widget is set, $query->origin is not.
 */
final readonly class SharedWidgetQueryReceived implements UpdateEvent
{
    public function __construct(public WidgetQuery $query) {}
}
