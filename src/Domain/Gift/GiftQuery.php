<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Gift;

use InvalidArgumentException;

/**
 * Which owned gifts to list and how. Kinds are included by default; switch off the ones not needed.
 */
final readonly class GiftQuery
{
    /**
     * @param int $limit 1-100 gifts per page
     * @param string $offset from OwnedGifts::$nextOffset; empty for the first page
     */
    public function __construct(
        public bool $unlimited = true,
        public bool $limitedUpgradable = true,
        public bool $limitedNonUpgradable = true,
        public bool $unique = true,
        public bool $fromBlockchain = true,
        public bool $sortByPrice = false,
        public int $limit = 100,
        public string $offset = '',
    ) {
        if ($limit < 1 || $limit > 100) {
            throw new InvalidArgumentException('Gifts are listed 1-100 per page.');
        }
    }

    public function after(string $offset): self
    {
        return new self($this->unlimited, $this->limitedUpgradable, $this->limitedNonUpgradable, $this->unique, $this->fromBlockchain, $this->sortByPrice, $this->limit, $offset);
    }
}
