<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Text;

use EugeneErg\TelegramBotApiClient\Domain\Text\Entity\MessageEntity;
use InvalidArgumentException;

/**
 * Text to send: either markup in one of the parse modes, or plain text with explicit entities.
 * Telegram does not accept both at once, so the two forms are separate named constructors.
 */
final readonly class MessageText
{
    /**
     * @param list<MessageEntity> $entities
     */
    private function __construct(
        public string $text,
        public ?ParseMode $parseMode,
        public array $entities,
    ) {
        if (trim($text) === '') {
            throw new InvalidArgumentException('Text must not be empty.');
        }
    }

    /**
     * A string is plain text; markup must be asked for explicitly with {@see html()} or {@see markdownV2()}.
     */
    public static function of(self|string $text): self
    {
        return is_string($text) ? self::plain($text) : $text;
    }

    public static function plain(string $text): self
    {
        return new self($text, null, []);
    }

    public static function html(string $html): self
    {
        return new self($html, ParseMode::Html, []);
    }

    public static function markdownV2(string $markdown): self
    {
        return new self($markdown, ParseMode::MarkdownV2, []);
    }

    public static function formatted(FormattedText $text): self
    {
        return new self($text->value, null, $text->entities);
    }

    public static function withEntities(string $text, MessageEntity ...$entities): self
    {
        return self::formatted(new FormattedText($text, ...$entities));
    }

    /**
     * Escapes text for safe insertion into {@see html()} markup.
     */
    public static function escapeHtml(string $text): string
    {
        return htmlspecialchars($text, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Escapes text for safe insertion into {@see markdownV2()} markup.
     */
    public static function escapeMarkdownV2(string $text): string
    {
        return (string) preg_replace('/([_*\[\]()~`>#+\-=|{}.!\\\\])/u', '\\\\$1', $text);
    }
}
