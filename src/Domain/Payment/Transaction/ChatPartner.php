<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Gift\Gift;

final readonly class ChatPartner implements TransactionPartner
{
    public function __construct(
        public Chat $chat,
        public ?Gift $gift = null,
    ) {}
}
