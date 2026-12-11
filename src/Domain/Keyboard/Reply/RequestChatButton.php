<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdministratorRights;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ButtonStyle;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;

/**
 * Asks the user to choose a group or a channel; the bot receives it as a
 * {@see \EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service\ChatShared} message. Private chats only.
 * Filters that are null do not restrict the choice.
 */
final readonly class RequestChatButton extends KeyboardButton
{
    private function __construct(
        string $text,
        public int $requestId,
        public bool $channel,
        public ?bool $forum,
        public ?bool $withUsername,
        public ?bool $ownedByUser,
        public ?AdministratorRights $userRights,
        public ?AdministratorRights $botRights,
        public bool $botIsMember,
        public bool $requestTitle,
        public bool $requestUsername,
        public bool $requestPhoto,
        ?CustomEmojiId $icon,
        ?ButtonStyle $style,
    ) {
        RequestId::check($requestId);
        parent::__construct($text, $icon, $style);
    }

    /**
     * @param int $requestId identifies the button in the reply; signed 32-bit, unique within the message
     * @param ?bool $forum true: only forums, false: only groups without topics
     * @param ?bool $ownedByUser true: only groups the user owns
     * @param ?AdministratorRights $userRights the user must have at least these rights in the group
     * @param ?AdministratorRights $botRights the bot must have at least these rights; implies $botIsMember
     * @param bool $botIsMember only groups the bot is a member of
     */
    public static function group(
        string $text,
        int $requestId,
        ?bool $forum = null,
        ?bool $withUsername = null,
        ?bool $ownedByUser = null,
        ?AdministratorRights $userRights = null,
        ?AdministratorRights $botRights = null,
        bool $botIsMember = false,
        bool $requestTitle = false,
        bool $requestUsername = false,
        bool $requestPhoto = false,
        ?CustomEmojiId $icon = null,
        ?ButtonStyle $style = null,
    ): self {
        return new self($text, $requestId, false, $forum, $withUsername, $ownedByUser, $userRights, $botRights, $botIsMember, $requestTitle, $requestUsername, $requestPhoto, $icon, $style);
    }

    /**
     * @param int $requestId identifies the button in the reply; signed 32-bit, unique within the message
     * @param ?bool $ownedByUser true: only channels the user owns
     * @param ?AdministratorRights $userRights the user must have at least these rights in the channel
     * @param ?AdministratorRights $botRights the bot must have at least these rights; implies $botIsMember
     * @param bool $botIsMember only channels the bot is a member of
     */
    public static function channel(
        string $text,
        int $requestId,
        ?bool $withUsername = null,
        ?bool $ownedByUser = null,
        ?AdministratorRights $userRights = null,
        ?AdministratorRights $botRights = null,
        bool $botIsMember = false,
        bool $requestTitle = false,
        bool $requestUsername = false,
        bool $requestPhoto = false,
        ?CustomEmojiId $icon = null,
        ?ButtonStyle $style = null,
    ): self {
        return new self($text, $requestId, true, null, $withUsername, $ownedByUser, $userRights, $botRights, $botIsMember, $requestTitle, $requestUsername, $requestPhoto, $icon, $style);
    }
}
