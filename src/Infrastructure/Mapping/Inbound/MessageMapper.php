<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Background;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\DirectMessages\DirectMessagesTopic;
use EugeneErg\TelegramBotApiClient\Domain\Chat\DirectMessages\DirectMessagesTopicId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Forum\TopicIconColor;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Profile\Community;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\FileUniqueId;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\ChecklistTaskId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;
use EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral\EphemeralMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\ExternalReply;
use EugeneErg\TelegramBotApiClient\Domain\Message\Forward;
use EugeneErg\TelegramBotApiClient\Domain\Message\GuestQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Message\InaccessibleMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\LinkPreviewOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\MaybeInaccessibleMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\MediaGroupId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageEffectId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Quote;
use EugeneErg\TelegramBotApiClient\Domain\Message\Reply;
use EugeneErg\TelegramBotApiClient\Domain\Message\Sender;
use EugeneErg\TelegramBotApiClient\Domain\Message\SuggestedPost\SuggestedPostInfo;
use EugeneErg\TelegramBotApiClient\Domain\Message\SuggestedPost\SuggestedPostRefundReason;
use EugeneErg\TelegramBotApiClient\Domain\Message\SuggestedPost\SuggestedPostState;
use EugeneErg\TelegramBotApiClient\Domain\Passport\EncryptedCredentials;
use EugeneErg\TelegramBotApiClient\Domain\Passport\EncryptedPassportElement;
use EugeneErg\TelegramBotApiClient\Domain\Passport\PassportElementType;
use EugeneErg\TelegramBotApiClient\Domain\Passport\PassportFile;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Currency;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarBalance;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Stars;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Ton;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollOptionId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\Story\Story;
use EugeneErg\TelegramBotApiClient\Domain\Story\StoryId;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Domain\Widget\Widget;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetId;
use EugeneErg\TelegramBotApiClient\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\UnknownFields;
use InvalidArgumentException;

/**
 * Messages: the envelope, the content and service events.
 *
 * @internal
 */
final readonly class MessageMapper
{
    /**
     * Fields that describe the envelope rather than the content; used to name unsupported content.
     */
    private const ENVELOPE_FIELDS = [
        'message_id', 'message_thread_id', 'direct_messages_topic', 'from', 'sender_chat', 'sender_boost_count',
        'sender_business_bot', 'sender_tag', 'receiver_user', 'ephemeral_message_id', 'date', 'guest_query_id',
        'business_connection_id', 'chat', 'forward_origin', 'is_topic_message', 'is_automatic_forward',
        'reply_to_message', 'external_reply', 'quote', 'reply_to_story', 'reply_to_checklist_task_id',
        'reply_to_poll_option_id', 'via_bot', 'guest_bot_caller_user', 'guest_bot_caller_chat', 'edit_date',
        'has_protected_content', 'is_from_offline', 'is_paid_post', 'media_group_id', 'author_signature',
        'paid_star_count', 'effect_id', 'suggested_post_info', 'reply_markup', 'caption', 'caption_entities',
        'show_caption_above_media', 'has_media_spoiler', 'entities', 'link_preview_options',
    ];

    private RichMessageMapper $rich;

    public function __construct(
        private UserMapper $users,
        private TextMapper $text,
        private FileMapper $files,
        private KeyboardMapper $keyboards,
        private MediaMapper $media,
        private PollMapper $polls,
        private PaymentMapper $payments,
        private GiftMapper $gifts,
        private Normalizer $normalizer,
    ) {
        $this->rich = new RichMessageMapper($users, $files, $keyboards, $normalizer);
    }

    public function message(W\Message $message): Message
    {
        try {
            $chat = $this->users->chat($message->chat);
            $keyboard = $message->replyMarkup === null ? null : $this->keyboards->inlineKeyboard($message->replyMarkup);
        } catch (InvalidArgumentException $exception) {
            throw MappingException::because('Invalid message envelope: ' . $exception->getMessage(), $exception);
        }

        return new Message(
            id: new MessageId($message->messageId),
            chat: $chat,
            sentAt: UserMapper::date($message->date),
            content: $this->content($message),
            sender: $this->sender($message),
            forward: $message->forwardOrigin === null ? null : new Forward\Forward(
                $this->forwardOrigin($message->forwardOrigin),
                $message->isAutomaticForward ?? false,
            ),
            reply: $this->reply($message),
            editedAt: $message->editDate === null ? null : UserMapper::date($message->editDate),
            threadId: $message->messageThreadId === null ? null : new MessageThreadId($message->messageThreadId),
            isTopicMessage: $message->isTopicMessage ?? false,
            viaBot: $message->viaBot === null ? null : $this->users->user($message->viaBot),
            mediaGroupId: $message->mediaGroupId === null ? null : new MediaGroupId($message->mediaGroupId),
            effectId: $message->effectId === null ? null : new MessageEffectId($message->effectId),
            businessConnectionId: $message->businessConnectionId === null ? null : new BusinessConnectionId($message->businessConnectionId),
            protectedContent: $message->hasProtectedContent ?? false,
            isFromOffline: $message->isFromOffline ?? false,
            keyboard: $keyboard,
            ephemeralId: $message->ephemeralMessageId === null ? null : new EphemeralMessageId($message->ephemeralMessageId),
            directMessagesTopic: $message->directMessagesTopic === null ? null : new DirectMessagesTopic(
                new DirectMessagesTopicId($message->directMessagesTopic->topicId),
                $message->directMessagesTopic->user === null ? null : $this->users->user($message->directMessagesTopic->user),
            ),
            suggestedPost: $this->suggestedPostInfo($message->suggestedPostInfo),
            guestQuery: $message->guestQueryId === null || $message->guestQueryId === '' ? null : new GuestQueryId($message->guestQueryId),
            guestCaller: match (true) {
                $message->guestBotCallerUser !== null => $this->users->user($message->guestBotCallerUser),
                $message->guestBotCallerChat !== null => $this->users->chat($message->guestBotCallerChat),
                default => null,
            },
            receiver: $message->receiverUser === null ? null : $this->users->user($message->receiverUser),
            senderTag: $message->senderTag,
            paidPost: $message->isPaidPost ?? false,
            paidPrice: $message->paidStarCount === null ? null : Stars::amount($message->paidStarCount),
        );
    }

    public function maybeInaccessible(W\MaybeInaccessibleMessage $message): MaybeInaccessibleMessage
    {
        return match (true) {
            $message instanceof W\Message => $this->message($message),
            $message instanceof W\InaccessibleMessage => new InaccessibleMessage(
                $this->users->chat($message->chat),
                new MessageId($message->messageId),
            ),
        };
    }

    private function sender(W\Message $message): ?Sender\Sender
    {
        if ($message->senderChat !== null) {
            return new Sender\ChatSender($this->users->chat($message->senderChat), $message->authorSignature, $message->senderBoostCount);
        }

        if ($message->from !== null) {
            return new Sender\UserSender(
                $this->users->user($message->from),
                $message->senderBusinessBot === null ? null : $this->users->user($message->senderBusinessBot),
            );
        }

        return null;
    }

    private function reply(W\Message $message): ?Reply
    {
        if ($message->replyToMessage === null && $message->quote === null && $message->externalReply === null && $message->replyToStory === null) {
            return null;
        }

        return new Reply(
            $message->replyToMessage === null ? null : $this->message($message->replyToMessage),
            $message->quote === null ? null : new Quote(
                $this->text->formatted($message->quote->text, $message->quote->entities),
                $message->quote->position,
                $message->quote->isManual ?? false,
                $message->quote->richTexts === null ? null : $this->rich->text($message->quote->richTexts),
            ),
            $message->externalReply === null ? null : $this->externalReply($message->externalReply, $message->chat),
            $message->replyToStory === null ? null : new Story($this->users->chat($message->replyToStory->chat), new StoryId($message->replyToStory->id)),
            $message->replyToChecklistTaskId === null ? null : new ChecklistTaskId($message->replyToChecklistTaskId),
            $message->replyToPollOptionId === null ? null : new PollOptionId($message->replyToPollOptionId),
        );
    }

    /**
     * The content is read through the same path as a message's own: the external reply carries the same content fields.
     */
    private function externalReply(W\ExternalReplyInfo $reply, W\Chat $chat): ExternalReply
    {
        // @infection-ignore-all placeholders: only the content fields of this message are read
        $content = new W\Message(
            messageId: 0,
            date: 0,
            chat: $chat,
            animation: $reply->animation,
            audio: $reply->audio,
            document: $reply->document,
            livePhoto: $reply->livePhoto,
            paidMedia: $reply->paidMedia,
            photo: $reply->photo,
            sticker: $reply->sticker,
            story: $reply->story,
            video: $reply->video,
            videoNote: $reply->videoNote,
            voice: $reply->voice,
            widget: $reply->widget,
            hasMediaSpoiler: $reply->hasMediaSpoiler,
            checklist: $reply->checklist,
            contact: $reply->contact,
            dice: $reply->dice,
            game: $reply->game,
            giveaway: $reply->giveaway,
            giveawayWinners: $reply->giveawayWinners,
            invoice: $reply->invoice,
            location: $reply->location,
            poll: $reply->poll,
            venue: $reply->venue,
        );

        try {
            $known = $this->knownContent($content);
        } catch (InvalidArgumentException|MappingException) {
            $known = null;
        }

        return new ExternalReply(
            $this->forwardOrigin($reply->origin),
            $reply->chat === null ? null : $this->users->chat($reply->chat),
            $reply->messageId === null ? null : new MessageId($reply->messageId),
            $known,
            $reply->linkPreviewOptions === null ? null : $this->linkPreview($reply->linkPreviewOptions),
        );
    }

    private function forwardOrigin(W\MessageOrigin $origin): Forward\ForwardOrigin
    {
        return match (true) {
            $origin instanceof W\MessageOriginUser => new Forward\UserOrigin(UserMapper::date($origin->date), $this->users->user($origin->senderUser)),
            $origin instanceof W\MessageOriginHiddenUser => new Forward\HiddenUserOrigin(UserMapper::date($origin->date), $origin->senderUserName),
            $origin instanceof W\MessageOriginChat => new Forward\ChatOrigin(UserMapper::date($origin->date), $this->users->chat($origin->senderChat), $origin->authorSignature),
            $origin instanceof W\MessageOriginChannel => new Forward\ChannelOrigin(
                UserMapper::date($origin->date),
                $this->users->chat($origin->chat),
                new MessageId($origin->messageId),
                $origin->authorSignature,
            ),
            $origin instanceof W\UnknownMessageOrigin => new Forward\UnknownOrigin(
                UserMapper::date(is_int($origin->data['date'] ?? null) ? $origin->data['date'] : 0),
                $origin->type,
                $origin->data,
            ),
        };
    }

    private function content(W\Message $message): Content\MessageContent
    {
        try {
            return $this->knownContent($message) ?? $this->unsupported($message);
        } catch (InvalidArgumentException|MappingException) {
            return $this->unsupported($message);
        }
    }

    private function knownContent(W\Message $message): ?Content\MessageContent
    {
        $caption = $this->text->optional($message->caption, $message->captionEntities);

        return match (true) {
            $message->text !== null => new Content\Text(
                $this->text->formatted($message->text, $message->entities),
                $message->linkPreviewOptions === null ? null : $this->linkPreview($message->linkPreviewOptions),
            ),
            $message->animation !== null => new Content\Animation(
                $this->files->animation($message->animation),
                $caption,
                $message->hasMediaSpoiler ?? false,
                $message->showCaptionAboveMedia ?? false,
            ),
            $message->photo !== null => new Content\Photo(
                $this->files->photoSizes($message->photo),
                $caption,
                $message->hasMediaSpoiler ?? false,
                $message->showCaptionAboveMedia ?? false,
            ),
            $message->livePhoto !== null => new Content\LivePhoto(
                $this->files->livePhoto($message->livePhoto),
                $caption,
                $message->hasMediaSpoiler ?? false,
                $message->showCaptionAboveMedia ?? false,
            ),
            $message->video !== null => new Content\Video(
                $this->files->video($message->video),
                $caption,
                $message->hasMediaSpoiler ?? false,
                $message->showCaptionAboveMedia ?? false,
            ),
            $message->audio !== null => new Content\Audio($this->files->audio($message->audio), $caption),
            $message->document !== null => new Content\Document($this->files->document($message->document), $caption),
            $message->voice !== null => new Content\Voice($this->files->voice($message->voice), $caption),
            $message->videoNote !== null => new Content\VideoNote($this->files->videoNote($message->videoNote)),
            $message->sticker !== null => new Content\Sticker($this->files->sticker($message->sticker)),
            $message->venue !== null => $this->media->venue($message->venue),
            $message->location !== null => $this->media->location($message->location),
            $message->poll !== null => new Content\PollContent($this->polls->poll($message->poll)),
            $message->paidMedia !== null => ($items = array_values(array_filter(array_map($this->media->paidMediaItem(...), $message->paidMedia->paidMedia)))) === []
                ? null
                : new Content\PaidMedia(
                    $message->paidMedia->starCount,
                    $items,
                    $this->text->optional($message->caption, $message->captionEntities),
                    $message->showCaptionAboveMedia ?? false,
                ),
            $message->checklist !== null => new Content\Checklist(
                $this->text->formatted($message->checklist->title, $message->checklist->titleEntities),
                array_map($this->checklistTask(...), $message->checklist->tasks),
                $message->checklist->othersCanAddTasks ?? false,
                $message->checklist->othersCanMarkTasksAsDone ?? false,
            ),
            $message->story !== null => new Content\ForwardedStory(new Story($this->users->chat($message->story->chat), new StoryId($message->story->id))),
            $message->giveaway !== null && $message->giveaway->chats !== [] => new Content\Giveaway(
                array_map($this->users->chat(...), $message->giveaway->chats),
                UserMapper::date($message->giveaway->winnersSelectionDate),
                $message->giveaway->winnerCount,
                $message->giveaway->onlyNewMembers ?? false,
                $message->giveaway->hasPublicWinners ?? false,
                $message->giveaway->prizeDescription,
                $message->giveaway->countryCodes ?? [],
                $message->giveaway->prizeStarCount,
                $message->giveaway->premiumSubscriptionMonthCount,
            ),
            $message->giveawayWinners !== null => new Content\GiveawayWinners(
                $this->users->chat($message->giveawayWinners->chat),
                new MessageId($message->giveawayWinners->giveawayMessageId),
                UserMapper::date($message->giveawayWinners->winnersSelectionDate),
                $message->giveawayWinners->winnerCount,
                array_map($this->users->user(...), $message->giveawayWinners->winners),
                $message->giveawayWinners->additionalChatCount,
                $message->giveawayWinners->prizeStarCount,
                $message->giveawayWinners->premiumSubscriptionMonthCount,
                $message->giveawayWinners->unclaimedPrizeCount,
                $message->giveawayWinners->onlyNewMembers ?? false,
                $message->giveawayWinners->wasRefunded ?? false,
                $message->giveawayWinners->prizeDescription,
            ),
            $message->invoice !== null => $this->payments->invoice($message->invoice),
            $message->game !== null => new Content\Game(
                $message->game->title,
                $message->game->description,
                $this->files->photoSizes($message->game->photo),
                $this->text->optional($message->game->text, $message->game->textEntities),
                $message->game->animation === null ? null : $this->files->animation($message->game->animation),
            ),
            $message->contact !== null => new Content\Contact(
                $message->contact->phoneNumber,
                $message->contact->firstName,
                $message->contact->lastName,
                $message->contact->userId === null ? null : new UserId($message->contact->userId),
                $message->contact->vcard,
            ),
            $message->richMessage !== null => $this->rich->content($message->richMessage),
            $message->widget !== null => new Content\WidgetContent(
                new Widget(
                    $message->widget->html,
                    $message->widget->id === null ? null : new WidgetId($message->widget->id),
                    $message->widget->width,
                    $message->widget->height,
                    $message->widget->publicData,
                    $message->widget->chatData,
                ),
                $this->text->optional($message->caption, $message->captionEntities),
                $message->showCaptionAboveMedia ?? false,
            ),
            $message->dice !== null => ($emoji = Content\DiceEmoji::tryFrom($message->dice->emoji)) === null
                ? null
                : new Content\Dice($emoji, $message->dice->value),
            default => $this->serviceEvent($message),
        };
    }

    private function serviceEvent(W\Message $message): ?Service\ServiceEvent
    {
        return match (true) {
            $message->newChatMembers !== null && $message->newChatMembers !== [] => new Service\MembersJoined(
                ...array_map($this->users->user(...), $message->newChatMembers),
            ),
            $message->leftChatMember !== null => new Service\MemberLeft($this->users->user($message->leftChatMember)),
            $message->newChatTitle !== null => new Service\TitleChanged($message->newChatTitle),
            $message->newChatPhoto !== null => new Service\PhotoChanged($this->files->photoSizes($message->newChatPhoto)),
            $message->deleteChatPhoto === true => new Service\ChatPhotoDeleted(),
            $message->groupChatCreated === true => new Service\GroupCreated(),
            $message->supergroupChatCreated === true => new Service\SupergroupCreated(),
            $message->channelChatCreated === true => new Service\ChannelCreated(),
            $message->migrateToChatId !== null => new Service\MigratedToSupergroup(new ChatId($message->migrateToChatId)),
            $message->migrateFromChatId !== null => new Service\MigratedFromGroup(new ChatId($message->migrateFromChatId)),
            $message->pinnedMessage !== null => new Service\MessagePinned($this->maybeInaccessible($message->pinnedMessage)),
            $message->successfulPayment !== null => new Service\PaymentSucceeded($this->payments->successfulPayment($message->successfulPayment)),
            $message->refundedPayment !== null => new Service\PaymentRefunded($this->payments->refundedPayment($message->refundedPayment)),
            $message->pollOptionAdded !== null => new Service\PollOptionAdded(
                new PollOptionId($message->pollOptionAdded->optionPersistentId),
                $this->text->formatted($message->pollOptionAdded->optionText, $message->pollOptionAdded->optionTextEntities),
                $message->pollOptionAdded->pollMessage === null ? null : $this->maybeInaccessible($message->pollOptionAdded->pollMessage),
            ),
            $message->pollOptionDeleted !== null => new Service\PollOptionDeleted(
                new PollOptionId($message->pollOptionDeleted->optionPersistentId),
                $this->text->formatted($message->pollOptionDeleted->optionText, $message->pollOptionDeleted->optionTextEntities),
                $message->pollOptionDeleted->pollMessage === null ? null : $this->maybeInaccessible($message->pollOptionDeleted->pollMessage),
            ),
            $message->forumTopicCreated !== null => new Service\TopicCreated(
                $message->forumTopicCreated->name,
                TopicIconColor::tryFrom($message->forumTopicCreated->iconColor),
                self::emoji($message->forumTopicCreated->iconCustomEmojiId),
                $message->forumTopicCreated->isNameImplicit ?? false,
            ),
            $message->forumTopicEdited !== null => new Service\TopicEdited(
                $message->forumTopicEdited->name,
                $message->forumTopicEdited->iconCustomEmojiId !== null,
                self::emoji($message->forumTopicEdited->iconCustomEmojiId),
            ),
            $message->forumTopicClosed !== null => new Service\TopicClosed(),
            $message->forumTopicReopened !== null => new Service\TopicReopened(),
            $message->generalForumTopicHidden !== null => new Service\GeneralTopicHidden(),
            $message->generalForumTopicUnhidden !== null => new Service\GeneralTopicUnhidden(),
            $message->messageAutoDeleteTimerChanged !== null => new Service\AutoDeleteTimerChanged(
                $message->messageAutoDeleteTimerChanged->messageAutoDeleteTime === 0 ? null : Duration::seconds($message->messageAutoDeleteTimerChanged->messageAutoDeleteTime),
            ),
            $message->boostAdded !== null => new Service\BoostAdded($message->boostAdded->boostCount),
            $message->proximityAlertTriggered !== null => new Service\ProximityAlertTriggered(
                $this->users->user($message->proximityAlertTriggered->traveler),
                $this->users->user($message->proximityAlertTriggered->watcher),
                $message->proximityAlertTriggered->distance,
            ),
            $message->videoChatScheduled !== null => new Service\VideoChatScheduled(UserMapper::date($message->videoChatScheduled->startDate)),
            $message->videoChatStarted !== null => new Service\VideoChatStarted(),
            $message->videoChatEnded !== null => new Service\VideoChatEnded(Duration::seconds($message->videoChatEnded->duration)),
            $message->videoChatParticipantsInvited !== null => new Service\VideoChatParticipantsInvited(
                array_map($this->users->user(...), $message->videoChatParticipantsInvited->users),
            ),
            $message->webAppData !== null => new Service\WebAppDataReceived($message->webAppData->data, $message->webAppData->buttonText),
            $message->writeAccessAllowed !== null => new Service\WriteAccessAllowed(
                $message->writeAccessAllowed->fromRequest ?? false,
                $message->writeAccessAllowed->webAppName,
                $message->writeAccessAllowed->fromAttachmentMenu ?? false,
                $message->writeAccessAllowed->inviter === null ? null : $this->users->user($message->writeAccessAllowed->inviter),
            ),
            $message->chatOwnerLeft !== null => new Service\ChatOwnerLeft(
                $message->chatOwnerLeft->newOwner === null ? null : $this->users->user($message->chatOwnerLeft->newOwner),
            ),
            $message->chatOwnerChanged !== null => new Service\ChatOwnerChanged($this->users->user($message->chatOwnerChanged->newOwner)),
            $message->usersShared !== null && $message->usersShared->users !== [] => new Service\UsersShared(
                $message->usersShared->requestId,
                array_map(fn(W\SharedUser $user): Service\SharedUser => new Service\SharedUser(
                    new UserId($user->userId),
                    $user->firstName,
                    $user->lastName,
                    UserMapper::username($user->username),
                    $user->photo === null ? null : $this->files->photoSizes($user->photo),
                ), $message->usersShared->users),
            ),
            $message->gift !== null => $this->gifts->received($message->gift, false),
            $message->giftUpgradeSent !== null => $this->gifts->received($message->giftUpgradeSent, true),
            $message->uniqueGift !== null => $this->gifts->uniqueReceived($message->uniqueGift),
            $message->checklistTasksDone !== null => new Service\ChecklistTasksDone(
                $message->checklistTasksDone->checklistMessage === null ? null : $this->message($message->checklistTasksDone->checklistMessage),
                array_map(static fn(int $id): ChecklistTaskId => new ChecklistTaskId($id), $message->checklistTasksDone->markedAsDoneTaskIds ?? []),
                array_map(static fn(int $id): ChecklistTaskId => new ChecklistTaskId($id), $message->checklistTasksDone->markedAsNotDoneTaskIds ?? []),
            ),
            $message->checklistTasksAdded !== null => new Service\ChecklistTasksAdded(
                $message->checklistTasksAdded->checklistMessage === null ? null : $this->message($message->checklistTasksAdded->checklistMessage),
                array_map($this->checklistTask(...), $message->checklistTasksAdded->tasks),
            ),
            $message->giveawayCreated !== null => new Service\GiveawayCreated($message->giveawayCreated->prizeStarCount),
            $message->giveawayCompleted !== null => new Service\GiveawayCompleted(
                $message->giveawayCompleted->winnerCount,
                $message->giveawayCompleted->unclaimedPrizeCount,
                $message->giveawayCompleted->giveawayMessage === null ? null : $this->message($message->giveawayCompleted->giveawayMessage),
                $message->giveawayCompleted->isStarGiveaway ?? false,
            ),
            $message->chatShared !== null => new Service\ChatShared($message->chatShared->requestId, new Service\SharedChat(
                new ChatId($message->chatShared->chatId),
                $message->chatShared->title,
                UserMapper::username($message->chatShared->username),
                $message->chatShared->photo === null ? null : $this->files->photoSizes($message->chatShared->photo),
            )),
            $message->managedBotCreated !== null => new Service\ManagedBotCreated($this->users->user($message->managedBotCreated->bot)),
            $message->suggestedPostApproved !== null => new Service\SuggestedPostApproved(
                $this->optionalMessage($message->suggestedPostApproved->suggestedPostMessage),
                UserMapper::date($message->suggestedPostApproved->sendDate),
                $message->suggestedPostApproved->price === null ? null : self::price($message->suggestedPostApproved->price),
            ),
            $message->suggestedPostApprovalFailed !== null => new Service\SuggestedPostApprovalFailed(
                $this->optionalMessage($message->suggestedPostApprovalFailed->suggestedPostMessage),
                self::price($message->suggestedPostApprovalFailed->price),
            ),
            $message->suggestedPostDeclined !== null => new Service\SuggestedPostDeclined(
                $this->optionalMessage($message->suggestedPostDeclined->suggestedPostMessage),
                $message->suggestedPostDeclined->comment,
            ),
            $message->suggestedPostPaid !== null => ($paid = $this->paid($message->suggestedPostPaid)) === null ? null : new Service\SuggestedPostPaid(
                $this->optionalMessage($message->suggestedPostPaid->suggestedPostMessage),
                $paid,
            ),
            $message->suggestedPostRefunded !== null => ($reason = SuggestedPostRefundReason::tryFrom($message->suggestedPostRefunded->reason)) === null ? null : new Service\SuggestedPostRefunded(
                $this->optionalMessage($message->suggestedPostRefunded->suggestedPostMessage),
                $reason,
            ),
            $message->chatBackgroundSet !== null => new Service\ChatBackgroundSet($this->background($message->chatBackgroundSet->type)),
            $message->communityChatAdded !== null => new Service\CommunityChatAdded(new Community($message->communityChatAdded->community->id, $message->communityChatAdded->community->name)),
            $message->communityChatJoined !== null => new Service\CommunityChatJoined(new Community($message->communityChatJoined->community->id, $message->communityChatJoined->community->name)),
            $message->communityChatRemoved !== null => new Service\CommunityChatRemoved(),
            $message->directMessagePriceChanged !== null => new Service\DirectMessagePriceChanged(
                $message->directMessagePriceChanged->areDirectMessagesEnabled,
                $message->directMessagePriceChanged->directMessageStarCount === null ? null : Stars::amount($message->directMessagePriceChanged->directMessageStarCount),
            ),
            $message->paidMessagePriceChanged !== null => new Service\PaidMessagePriceChanged(Stars::amount($message->paidMessagePriceChanged->paidMessageStarCount)),
            $message->paidMessagesWaived !== null => new Service\PaidMessagesWaived(),
            $message->tonWalletTransfer !== null => new Service\TonWalletTransferred(
                $message->tonWalletTransfer->transactionId === '' ? null : $message->tonWalletTransfer->transactionId,
                $message->tonWalletTransfer->peerAddress,
                self::nanotons($message->tonWalletTransfer->amount),
                $message->tonWalletTransfer->comment,
            ),
            $message->connectedWebsite !== null => new Service\WebsiteConnected($message->connectedWebsite),
            $message->passportData !== null => new Service\PassportDataReceived(
                array_map($this->passportElement(...), $message->passportData->data),
                new EncryptedCredentials($message->passportData->credentials->data, $message->passportData->credentials->hash, $message->passportData->credentials->secret),
            ),
            default => null,
        };
    }

    private static function nanotons(string $amount): Money
    {
        $nanotons = filter_var($amount, FILTER_VALIDATE_INT);

        if ($nanotons === false) {
            throw MappingException::because('Invalid TON transfer amount.');
        }

        return new Money($nanotons, Ton::currency());
    }

    private function background(W\BackgroundType $type): Background\Background
    {
        return match (true) {
            $type instanceof W\BackgroundTypeFill => new Background\FillBackground(self::fill($type->fill), $type->darkThemeDimming),
            $type instanceof W\BackgroundTypeWallpaper => new Background\WallpaperBackground(
                $this->files->document($type->document),
                $type->darkThemeDimming,
                $type->isBlurred ?? false,
                $type->isMoving ?? false,
            ),
            $type instanceof W\BackgroundTypePattern => new Background\PatternBackground(
                $this->files->document($type->document),
                self::fill($type->fill),
                $type->intensity,
                $type->isInverted ?? false,
                $type->isMoving ?? false,
            ),
            $type instanceof W\BackgroundTypeChatTheme => new Background\ChatThemeBackground($type->themeName),
            $type instanceof W\UnknownBackgroundType => throw MappingException::unknown('background type', $type->getDiscriminator()),
        };
    }

    private static function fill(W\BackgroundFill $fill): Background\BackgroundFill
    {
        return match (true) {
            $fill instanceof W\BackgroundFillSolid => new Background\SolidFill($fill->color),
            $fill instanceof W\BackgroundFillGradient => new Background\GradientFill($fill->topColor, $fill->bottomColor, $fill->rotationAngle),
            $fill instanceof W\BackgroundFillFreeformGradient => new Background\FreeformGradientFill($fill->colors),
            $fill instanceof W\UnknownBackgroundFill => throw MappingException::unknown('background fill', $fill->getDiscriminator()),
        };
    }

    private function passportElement(W\EncryptedPassportElement $element): EncryptedPassportElement
    {
        $file = static fn(W\PassportFile $file): PassportFile => new PassportFile(
            new FileId($file->fileId),
            new FileUniqueId($file->fileUniqueId),
            $file->fileSize,
            UserMapper::date($file->fileDate),
        );

        return new EncryptedPassportElement(
            PassportElementType::tryFrom($element->type) ?? throw MappingException::because(sprintf('Unknown passport element type "%s".', $element->type)),
            $element->hash,
            $element->data,
            $element->phoneNumber,
            $element->email,
            array_map($file, $element->files ?? []),
            $element->frontSide === null ? null : $file($element->frontSide),
            $element->reverseSide === null ? null : $file($element->reverseSide),
            $element->selfie === null ? null : $file($element->selfie),
            array_map($file, $element->translation ?? []),
        );
    }

    private function optionalMessage(?W\Message $message): ?Message
    {
        return $message === null ? null : $this->message($message);
    }

    private function paid(W\SuggestedPostPaid $paid): StarBalance|Money|null
    {
        return match (true) {
            $paid->currency === Stars::CURRENCY && $paid->starAmount !== null => new StarBalance($paid->starAmount->amount, $paid->starAmount->nanostarAmount ?? 0),
            $paid->currency === Ton::CURRENCY && $paid->amount !== null => Ton::nanotons($paid->amount),
            default => null,
        };
    }

    private static function price(W\SuggestedPostPrice $price): Money
    {
        return $price->currency === ''
            ? throw MappingException::because('A suggested post price has no currency.')
            : new Money($price->amount, new Currency($price->currency));
    }

    private function suggestedPostInfo(?W\SuggestedPostInfo $info): ?SuggestedPostInfo
    {
        $state = $info === null ? null : SuggestedPostState::tryFrom($info->state);

        return $info === null || $state === null ? null : new SuggestedPostInfo(
            $state,
            $info->price === null ? null : self::price($info->price),
            $info->sendDate === null ? null : UserMapper::date($info->sendDate),
        );
    }

    private function checklistTask(W\ChecklistTask $task): Content\ChecklistTask
    {
        return new Content\ChecklistTask(
            new ChecklistTaskId($task->id),
            $this->text->formatted($task->text, $task->textEntities),
            match (true) {
                $task->completedByUser !== null => $this->users->user($task->completedByUser),
                $task->completedByChat !== null => $this->users->chat($task->completedByChat),
                default => null,
            },
            $task->completionDate === null || $task->completionDate === 0 ? null : UserMapper::date($task->completionDate),
        );
    }

    private static function emoji(?string $id): ?CustomEmojiId
    {
        return $id === null || $id === '' ? null : new CustomEmojiId($id);
    }



    private function linkPreview(W\LinkPreviewOptions $options): LinkPreviewOptions
    {
        return new LinkPreviewOptions(
            $options->isDisabled ?? false,
            $options->url === null ? null : new Url($options->url),
            $options->preferSmallMedia ?? false,
            $options->preferLargeMedia ?? false,
            $options->showAboveText ?? false,
        );
    }

    private function unsupported(W\Message $message): Content\UnsupportedContent
    {
        /** @var array<string, mixed> $data */
        $data = $this->normalizer->normalize($message, null);
        $data += UnknownFields::of($message);
        $kind = 'unknown';

        foreach (array_keys($data) as $field) {
            if (!in_array($field, self::ENVELOPE_FIELDS, true)) {
                $kind = $field;

                break;
            }
        }

        return new Content\UnsupportedContent($kind, $data);
    }
}
