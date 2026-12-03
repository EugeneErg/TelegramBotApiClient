<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Passport;

/**
 * Base64-encoded data needed to decrypt passport elements.
 */
final readonly class EncryptedCredentials
{
    /**
     * @param string $secret encrypted with the bot's public RSA key
     */
    public function __construct(public string $data, public string $hash, public string $secret) {}
}
