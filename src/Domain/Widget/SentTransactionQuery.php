<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Widget;

/**
 * The user sent a TON transaction from their wallet.
 */
final readonly class SentTransactionQuery implements WidgetQueryKind
{
    public function __construct(public TonWallet $wallet, public string $messageHash) {}
}
