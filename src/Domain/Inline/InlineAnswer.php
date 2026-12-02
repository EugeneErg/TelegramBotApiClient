<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline;

use EugeneErg\TelegramBotApiClient\Domain\Inline\Result\InlineResult;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use InvalidArgumentException;

/**
 * Answer to an inline query: up to 50 results and how to show and cache them. Immutable.
 */
final readonly class InlineAnswer
{
    public const MAX_RESULTS = 50;

    /**
     * @param list<InlineResult> $results
     */
    private function __construct(
        public array $results,
        public ?Duration $cacheTime = null,
        public bool $personal = false,
        public ?string $nextOffset = null,
        public ?InlineResultsButton $button = null,
    ) {
        if (count($results) > self::MAX_RESULTS) {
            throw new InvalidArgumentException(sprintf('An inline answer holds at most %d results.', self::MAX_RESULTS));
        }

        $ids = array_map(static fn(InlineResult $result): string => $result->id->value, $results);

        if (count($ids) !== count(array_unique($ids))) {
            throw new InvalidArgumentException('Inline result ids must be unique within an answer.');
        }

        if ($nextOffset !== null && ($nextOffset === '' || strlen($nextOffset) > 64)) {
            throw new InvalidArgumentException('Next offset must be 1-64 bytes.');
        }
    }

    /**
     * No results is a valid answer too: the user sees nothing (or only the button).
     */
    public static function of(InlineResult ...$results): self
    {
        return new self(array_values($results));
    }

    /**
     * How long Telegram may serve this answer from its cache; 5 minutes by default.
     */
    public function cachedFor(Duration $time): self
    {
        return new self($this->results, $time, $this->personal, $this->nextOffset, $this->button);
    }

    /**
     * Cache the answer only for the user who asked, e.g. when results depend on the user.
     */
    public function personal(): self
    {
        return new self($this->results, $this->cacheTime, true, $this->nextOffset, $this->button);
    }

    /**
     * There are more results: Telegram sends the same query with this offset ({@see InlineQuery::$offset})
     * when the user scrolls to the end. Without it the list is complete.
     */
    public function nextPage(string $offset): self
    {
        return new self($this->results, $this->cacheTime, $this->personal, $offset, $this->button);
    }

    public function withButton(InlineResultsButton $button): self
    {
        return new self($this->results, $this->cacheTime, $this->personal, $this->nextOffset, $button);
    }
}
