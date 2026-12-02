<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction;

enum WithdrawalStatus
{
    case Pending;
    case Succeeded;
    case Failed;
}
