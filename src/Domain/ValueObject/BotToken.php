<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\ValueObject;

use InvalidArgumentException;

/**
 * Bot authentication token issued by @BotFather.
 *
 * The raw value is never exposed through var_dump()/print_r() to avoid leaking it into logs.
 */
final readonly class BotToken
{
    private const PATTERN = '/^(\d+):[A-Za-z0-9_-]+$/D';

    private function __construct(
        private string $value,
        private int $botId,
    ) {}

    public static function fromString(string $value): self
    {
        if (preg_match(self::PATTERN, $value, $matches) !== 1) {
            throw new InvalidArgumentException('Bot token must look like "<bot_id>:<secret>".');
        }

        return new self($value, (int) $matches[1]);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function botId(): int
    {
        return $this->botId;
    }

    /**
     * Replaces every occurrence of the token in the given text, e.g. in a transport error message.
     */
    public function redact(string $text): string
    {
        return str_replace($this->value, $this->botId . ':***', $text);
    }

    public function equals(self $other): bool
    {
        return hash_equals($this->value, $other->value);
    }

    /**
     * @return array{botId: int, value: string}
     */
    public function __debugInfo(): array
    {
        return ['botId' => $this->botId, 'value' => '***'];
    }
}
