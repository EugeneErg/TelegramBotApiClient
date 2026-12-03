<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Widget;

/**
 * A user's TON wallet as reported by a widget query.
 */
final readonly class TonWallet
{
    /**
     * @param numeric-string $balance in nanotons, as a decimal string
     * @param ?string $publicKey hex-encoded; null if unknown
     * @param ?string $stateInit base64-encoded StateInit of the wallet contract; known together with the public key
     */
    public function __construct(
        public string $address,
        public string $balance,
        public ?string $publicKey = null,
        public ?string $stateInit = null,
    ) {}
}
