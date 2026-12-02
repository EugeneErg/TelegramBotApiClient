<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Member;

/**
 * What an administrator may do. Rights that apply only to channels, supergroups or forums
 * are ignored in other chats.
 */
enum AdminRight
{
    /** See the event log, boost list, members, hidden members; ignore slow mode. Implied by any other right. */
    case ManageChat;
    case DeleteMessages;
    case ManageVideoChats;
    /** Restrict, ban and unban members; see channel member list. */
    case RestrictMembers;
    /** Add administrators with a subset of own rights, or demote those they promoted. */
    case PromoteMembers;
    case ChangeInfo;
    case InviteUsers;
    case PostStories;
    case EditStories;
    case DeleteStories;
    /** Channels only. */
    case PostMessages;
    /** Channels only: edit messages of other users and pin messages. */
    case EditMessages;
    /** Groups and supergroups only. */
    case PinMessages;
    /** Supergroups only: create, rename, close and reopen forum topics. */
    case ManageTopics;
    /** Channels only: manage direct messages of the channel. */
    case ManageDirectMessages;
    /** Edit tags of regular members. */
    case ManageTags;
    case SendWelcomeMessages;
}
