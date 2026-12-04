<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply;

use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ButtonStyle;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use InvalidArgumentException;

/**
 * A button of a reply keyboard. A plain {@see TextButton} sends its text as a message.
 *
 * @phpstan-sealed RequestChatButton|RequestContactButton|RequestLocationButton|RequestManagedBotButton|RequestPollButton|RequestUsersButton|TextButton|WebAppButton
 */
abstract readonly class KeyboardButton
{
    public function __construct(
        public string $text,
        public ?CustomEmojiId $icon = null,
        public ?ButtonStyle $style = null,
    ) {
        if ($text === '') {
            throw new InvalidArgumentException('Button text must not be empty.');
        }
    }
}
