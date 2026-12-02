<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard;

enum ButtonStyle: string
{
    case Danger = 'danger';
    case Success = 'success';
    case Primary = 'primary';
}
