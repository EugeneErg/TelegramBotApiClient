<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdministratorRights;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdminRight;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatPermission;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatPermissions;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;

/**
 * @internal
 */
final readonly class ChatMapper
{
    /**
     * Every permission is sent explicitly, so what is not granted is forbidden.
     */
    public function permissions(ChatPermissions $permissions): W\ChatPermissions
    {
        return new W\ChatPermissions(
            canSendMessages: $permissions->allows(ChatPermission::SendMessages),
            canSendAudios: $permissions->allows(ChatPermission::SendAudios),
            canSendDocuments: $permissions->allows(ChatPermission::SendDocuments),
            canSendPhotos: $permissions->allows(ChatPermission::SendPhotos),
            canSendVideos: $permissions->allows(ChatPermission::SendVideos),
            canSendVideoNotes: $permissions->allows(ChatPermission::SendVideoNotes),
            canSendVoiceNotes: $permissions->allows(ChatPermission::SendVoiceNotes),
            canSendPolls: $permissions->allows(ChatPermission::SendPolls),
            canSendOtherMessages: $permissions->allows(ChatPermission::SendOtherMessages),
            canAddWebPagePreviews: $permissions->allows(ChatPermission::AddWebPagePreviews),
            canReactToMessages: $permissions->allows(ChatPermission::ReactToMessages),
            canEditTag: $permissions->allows(ChatPermission::EditTag),
            canChangeInfo: $permissions->allows(ChatPermission::ChangeInfo),
            canInviteUsers: $permissions->allows(ChatPermission::InviteUsers),
            canPinMessages: $permissions->allows(ChatPermission::PinMessages),
            canManageTopics: $permissions->allows(ChatPermission::ManageTopics),
        );
    }

    /**
     * Every right is sent explicitly, so what is not granted is revoked.
     *
     * @return array{isAnonymous: bool, canManageChat: bool, canDeleteMessages: bool, canManageVideoChats: bool, canRestrictMembers: bool, canPromoteMembers: bool, canChangeInfo: bool, canInviteUsers: bool, canPostStories: bool, canEditStories: bool, canDeleteStories: bool, canPostMessages: bool, canEditMessages: bool, canPinMessages: bool, canManageTopics: bool, canManageDirectMessages: bool, canManageTags: bool, canSendWelcomeMessages: bool}
     */
    public function rights(AdministratorRights $rights): array
    {
        return [
            'isAnonymous' => $rights->anonymous,
            'canManageChat' => $rights->allows(AdminRight::ManageChat),
            'canDeleteMessages' => $rights->allows(AdminRight::DeleteMessages),
            'canManageVideoChats' => $rights->allows(AdminRight::ManageVideoChats),
            'canRestrictMembers' => $rights->allows(AdminRight::RestrictMembers),
            'canPromoteMembers' => $rights->allows(AdminRight::PromoteMembers),
            'canChangeInfo' => $rights->allows(AdminRight::ChangeInfo),
            'canInviteUsers' => $rights->allows(AdminRight::InviteUsers),
            'canPostStories' => $rights->allows(AdminRight::PostStories),
            'canEditStories' => $rights->allows(AdminRight::EditStories),
            'canDeleteStories' => $rights->allows(AdminRight::DeleteStories),
            'canPostMessages' => $rights->allows(AdminRight::PostMessages),
            'canEditMessages' => $rights->allows(AdminRight::EditMessages),
            'canPinMessages' => $rights->allows(AdminRight::PinMessages),
            'canManageTopics' => $rights->allows(AdminRight::ManageTopics),
            'canManageDirectMessages' => $rights->allows(AdminRight::ManageDirectMessages),
            'canManageTags' => $rights->allows(AdminRight::ManageTags),
            'canSendWelcomeMessages' => $rights->allows(AdminRight::SendWelcomeMessages),
        ];
    }
}
