<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction;

/**
 * The other side of a Telegram Stars transaction.
 *
 * @phpstan-sealed AffiliateProgramPartner|ChatPartner|FragmentPartner|OtherPartner|TelegramAdsPartner|TelegramApiPartner|UserPartner
 */
interface TransactionPartner {}
