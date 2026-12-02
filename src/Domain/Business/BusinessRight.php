<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Business;

/**
 * What a business account allows the bot to do.
 */
enum BusinessRight
{
    /** Reply to messages in chats active in the last 24 hours. */
    case Reply;
    /** Mark incoming private messages as read. */
    case ReadMessages;
    /** Delete messages sent by the bot. */
    case DeleteSentMessages;
    /** Delete all private messages in managed chats. */
    case DeleteAllMessages;
    case EditName;
    case EditBio;
    case EditProfilePhoto;
    case EditUsername;
    case ChangeGiftSettings;
    case ViewGiftsAndStars;
    case ConvertGiftsToStars;
    case TransferAndUpgradeGifts;
    case TransferStars;
    /** Post, edit and delete stories on behalf of the account. */
    case ManageStories;
}
