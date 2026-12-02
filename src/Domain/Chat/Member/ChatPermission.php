<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Member;

/**
 * What members of a group may do. Each permission stands on its own: none implies another.
 */
enum ChatPermission
{
    case SendMessages;
    case SendAudios;
    case SendDocuments;
    case SendPhotos;
    case SendVideos;
    case SendVideoNotes;
    case SendVoiceNotes;
    case SendPolls;
    /** Stickers, animations, games and inline bot results. */
    case SendOtherMessages;
    case AddWebPagePreviews;
    case ReactToMessages;
    /** Edit their own member tag. */
    case EditTag;
    /** Change the title, photo and other settings; ignored in public supergroups. */
    case ChangeInfo;
    case InviteUsers;
    /** Ignored in public supergroups. */
    case PinMessages;
    /** Create forum topics. */
    case ManageTopics;
}
