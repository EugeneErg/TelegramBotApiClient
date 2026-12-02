<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

/**
 * Kinds of updates, used to choose which updates to receive (allowed_updates).
 */
enum UpdateType: string
{
    /** New incoming message of any kind - text, photo, sticker, etc. */
    case Message = 'message';
    /** New version of a message that is known to the bot and was edited. This update may at times be triggered by changes to message fields that are either unavailable or not actively used by your bot. */
    case EditedMessage = 'edited_message';
    /** New incoming channel post of any kind - text, photo, sticker, etc. */
    case ChannelPost = 'channel_post';
    /** New version of a channel post that is known to the bot and was edited. This update may at times be triggered by changes to message fields that are either unavailable or not actively used by your bot. */
    case EditedChannelPost = 'edited_channel_post';
    /** The bot was connected to or disconnected from a business account, or a user edited an existing connection with the bot */
    case BusinessConnection = 'business_connection';
    /** New message from a connected business account */
    case BusinessMessage = 'business_message';
    /** New version of a message from a connected business account */
    case EditedBusinessMessage = 'edited_business_message';
    /** Messages were deleted from a connected business account */
    case DeletedBusinessMessages = 'deleted_business_messages';
    /** New guest message. The bot can use the field Message.guest_query_id and the method answerGuestQuery to send a message in response. */
    case GuestMessage = 'guest_message';
    /** A reaction to a message was changed by a user. The bot must be an administrator in the chat and must explicitly specify "message_reaction" in the list of allowed_updates to receive these updates. The update isn't received for reactions set by bots. */
    case MessageReaction = 'message_reaction';
    /** Reactions to a message with anonymous reactions were changed. The bot must be an administrator in the chat and must explicitly specify "message_reaction_count" in the list of allowed_updates to receive these updates. The updates are grouped and can be sent with delay up to a few minutes. */
    case MessageReactionCount = 'message_reaction_count';
    /** New incoming inline query */
    case InlineQuery = 'inline_query';
    /** The result of an inline query that was chosen by a user and sent to their chat partner. Please see our documentation on the feedback collecting for details on how to enable these updates for your bot. The updates can also be enabled using the parameter inline_feedback_share_denominator of the method setMySettings. */
    case ChosenInlineResult = 'chosen_inline_result';
    /** New incoming callback query */
    case CallbackQuery = 'callback_query';
    /** New incoming query from a widget in a message sent by the bot or via the bot */
    case WidgetQuery = 'widget_query';
    /** New incoming query from a forwarded message with a shared widget */
    case SharedWidgetQuery = 'shared_widget_query';
    /** New incoming shipping query. Only for invoices with flexible price. */
    case ShippingQuery = 'shipping_query';
    /** New incoming pre-checkout query. Contains full information about checkout. */
    case PreCheckoutQuery = 'pre_checkout_query';
    /** A user purchased paid media with a non-empty payload sent by the bot in a non-channel chat */
    case PurchasedPaidMedia = 'purchased_paid_media';
    /** New poll state. Bots receive only updates about manually stopped polls and polls, which are sent by the bot. */
    case Poll = 'poll';
    /** A user changed their answer in a non-anonymous poll. Bots receive new votes only in polls that were sent by the bot itself. */
    case PollAnswer = 'poll_answer';
    /** The bot's chat member status was updated in a chat. For private chats, this update is received only when the bot is blocked or unblocked by the user. */
    case MyChatMember = 'my_chat_member';
    /** A chat member's status was updated in a chat. The bot must be an administrator in the chat and must explicitly specify "chat_member" in the list of allowed_updates to receive these updates. */
    case ChatMember = 'chat_member';
    /** A request to join the chat has been sent. The bot must have the can_invite_users administrator right in the chat to receive these updates. */
    case ChatJoinRequest = 'chat_join_request';
    /** A chat boost was added or changed. The bot must be an administrator in the chat to receive these updates. */
    case ChatBoost = 'chat_boost';
    /** A boost was removed from a chat. The bot must be an administrator in the chat to receive these updates. */
    case RemovedChatBoost = 'removed_chat_boost';
    /** A new bot was created to be managed by the bot, or token or owner of a managed bot was changed */
    case ManagedBot = 'managed_bot';
    /** User payment subscription has changed */
    case Subscription = 'subscription';
    /** A user asked the bot to stop the generation of a message */
    case StoppedMessageGeneration = 'stopped_message_generation';
}
