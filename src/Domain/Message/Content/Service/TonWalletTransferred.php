<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;

/**
 * TON were transferred to or from the user's wallet.
 */
final readonly class TonWalletTransferred implements ServiceEvent
{
    /**
     * @param ?string $transactionId null while the transfer has not been sent
     * @param Money $amount in nanotons; negative for outgoing transfers
     * @param ?string $comment null if there is none or it is encrypted
     */
    public function __construct(
        public ?string $transactionId,
        public string $peerAddress,
        public Money $amount,
        public ?string $comment = null,
    ) {}
}
