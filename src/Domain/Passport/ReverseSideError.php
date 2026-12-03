<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Passport;

/**
 * An issue with the reverse side of a document.
 */
final readonly class ReverseSideError extends PassportElementError
{
    /**
     * @param string $fileHash base64-encoded
     */
    public function __construct(PassportElementType $type, public string $fileHash, string $message)
    {
        parent::__construct($type, $message);
    }

    protected function accepts(PassportElementType $type): bool
    {
        return in_array($type, [PassportElementType::DriverLicense, PassportElementType::IdentityCard], true);
    }
}
