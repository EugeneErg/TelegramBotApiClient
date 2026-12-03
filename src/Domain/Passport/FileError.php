<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Passport;

/**
 * An issue with a document scan.
 */
final readonly class FileError extends PassportElementError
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
        return $type->isAddressDocument();
    }
}
