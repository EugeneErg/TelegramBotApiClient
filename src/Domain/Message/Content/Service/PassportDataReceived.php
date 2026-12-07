<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Passport\EncryptedCredentials;
use EugeneErg\TelegramBotApiClient\Domain\Passport\EncryptedPassportElement;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

/**
 * The user shared Telegram Passport data with the bot. The data is encrypted with the bot's key.
 */
final readonly class PassportDataReceived implements ServiceEvent
{
    /**
     * @param list<EncryptedPassportElement> $elements
     */
    public function __construct(public array $elements, public EncryptedCredentials $credentials)
    {
        Elements::check($elements, 'Passport data received elements', EncryptedPassportElement::class);
    }
}
