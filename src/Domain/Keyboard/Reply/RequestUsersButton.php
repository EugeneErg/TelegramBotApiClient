<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply;

use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ButtonStyle;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use InvalidArgumentException;

/**
 * Asks the user to choose users; the bot receives them as a {@see \EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service\UsersShared}
 * message. Private chats only.
 */
final readonly class RequestUsersButton extends KeyboardButton
{
    /**
     * @param int $requestId identifies the button in the reply; signed 32-bit, unique within the message
     * @param ?bool $bots true: only bots, false: only people, null: anyone
     * @param ?bool $premium true: only Telegram Premium users, false: only users without it, null: anyone
     * @param int $maxQuantity how many users can be chosen, 1-10
     */
    public function __construct(
        string $text,
        public int $requestId,
        public ?bool $bots = null,
        public ?bool $premium = null,
        public int $maxQuantity = 1,
        public bool $requestName = false,
        public bool $requestUsername = false,
        public bool $requestPhoto = false,
        ?CustomEmojiId $icon = null,
        ?ButtonStyle $style = null,
    ) {
        RequestId::check($requestId);

        if ($maxQuantity < 1 || $maxQuantity > 10) {
            throw new InvalidArgumentException('Users can be requested 1-10 at a time.');
        }

        parent::__construct($text, $icon, $style);
    }
}
