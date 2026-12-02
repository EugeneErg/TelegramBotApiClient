<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline;

/**
 * A button kind that the domain model does not cover yet, kept with its raw data
 * so that a received keyboard can be sent back unchanged.
 */
final readonly class UnsupportedButton extends InlineButton
{
    /**
     * @param array<string, mixed> $data the button exactly as received from Telegram
     */
    public function __construct(string $text, public array $data)
    {
        parent::__construct($text);
    }
}
