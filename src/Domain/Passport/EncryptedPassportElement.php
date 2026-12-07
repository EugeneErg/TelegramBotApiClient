<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Passport;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

/**
 * A Telegram Passport element as shared with the bot.
 */
final readonly class EncryptedPassportElement
{
    /**
     * @param string $hash base64; identifies the element in an {@see UnspecifiedError}
     * @param ?string $data base64-encoded encrypted data for personal details, identity documents and the address
     * @param ?string $phoneNumber verified, for the phone number element
     * @param ?string $email verified, for the email element
     * @param list<PassportFile> $files
     * @param list<PassportFile> $translation
     */
    public function __construct(
        public PassportElementType $type,
        public string $hash,
        public ?string $data = null,
        public ?string $phoneNumber = null,
        public ?string $email = null,
        public array $files = [],
        public ?PassportFile $frontSide = null,
        public ?PassportFile $reverseSide = null,
        public ?PassportFile $selfie = null,
        public array $translation = [],
    ) {
        Elements::check($files, 'Encrypted passport element files', PassportFile::class);
        Elements::check($translation, 'Encrypted passport element translation', PassportFile::class);
    }
}
