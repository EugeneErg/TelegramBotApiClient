<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich;

enum RichButtonStyle: string
{
    case Danger = 'danger';
    case Success = 'success';
    case Primary = 'primary';
    /** shown as a regular link without borders */
    case Link = 'link';
}
