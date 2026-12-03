<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Passport;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use InvalidArgumentException;

/**
 * An issue with the translation of a document.
 */
final readonly class TranslationFilesError extends PassportElementError
{
    /** @var non-empty-list<string> */
    public array $fileHashes;

    /**
     * @param array<mixed> $fileHashes base64-encoded hashes, at least one
     */
    public function __construct(PassportElementType $type, array $fileHashes, string $message)
    {
        Elements::check($fileHashes, 'File hashes', 'string');
        /** @var list<string> $fileHashes */
        $fileHashes = array_values($fileHashes);

        if ($fileHashes === []) {
            throw new InvalidArgumentException('At least one file hash is required.');
        }

        $this->fileHashes = $fileHashes;
        parent::__construct($type, $message);
    }

    protected function accepts(PassportElementType $type): bool
    {
        return $type->isIdentityDocument() || $type->isAddressDocument();
    }
}
