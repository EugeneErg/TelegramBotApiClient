<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Passport;

/**
 * An issue in an unspecified place; resolved when new data is added.
 */
final readonly class UnspecifiedError extends PassportElementError
{
    /**
     * @param string $elementHash base64-encoded
     */
    public function __construct(PassportElementType $type, public string $elementHash, string $message)
    {
        parent::__construct($type, $message);
    }

    protected function accepts(PassportElementType $type): bool
    {
        return true;
    }
}
