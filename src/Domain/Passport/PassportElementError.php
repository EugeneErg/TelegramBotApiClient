<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Passport;

use InvalidArgumentException;
use ReflectionClass;

/**
 * An error in an element of Telegram Passport data the user submitted. The user cannot submit
 * the data again until the erroneous part changes. Each kind accepts only the sections Telegram allows for it.
 *
 * @phpstan-sealed DataFieldError|FileError|FilesError|FrontSideError|ReverseSideError|SelfieError|TranslationFileError|TranslationFilesError|UnspecifiedError
 */
abstract readonly class PassportElementError
{
    public function __construct(public PassportElementType $type, public string $message)
    {
        if (!$this->accepts($type)) {
            throw new InvalidArgumentException(sprintf('%s cannot refer to the "%s" section.', (new ReflectionClass($this))->getShortName(), $type->value));
        }
    }

    abstract protected function accepts(PassportElementType $type): bool;
}
