<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Background;

final readonly class ChatThemeBackground implements Background
{
    public function __construct(public string $themeName) {}
}
