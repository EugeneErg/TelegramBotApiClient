<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Widget;

/**
 * Data signed by the user's TON wallet for the domain "bot<bot_id>"; verify the signature before trusting it.
 */
final readonly class SignedDataQuery implements WidgetQueryKind
{
    /**
     * @param string $signData JSON-serialized signed data
     */
    public function __construct(public TonWallet $wallet, public string $signData) {}
}
