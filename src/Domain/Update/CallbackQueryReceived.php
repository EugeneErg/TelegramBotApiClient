<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackQuery;

final readonly class CallbackQueryReceived implements UpdateEvent
{
    public function __construct(public CallbackQuery $query) {}
}
