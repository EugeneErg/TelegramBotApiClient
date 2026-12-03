<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Passport;

/**
 * An issue in a data field; resolved when its value changes.
 */
final readonly class DataFieldError extends PassportElementError
{
    /**
     * @param string $dataHash base64-encoded
     */
    public function __construct(PassportElementType $type, public string $fieldName, public string $dataHash, string $message)
    {
        parent::__construct($type, $message);
    }

    protected function accepts(PassportElementType $type): bool
    {
        return in_array($type, [PassportElementType::PersonalDetails, PassportElementType::Address], true) || $type->isIdentityDocument();
    }
}
