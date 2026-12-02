<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;
use EugeneErg\TelegramBotApiClient\Domain\Message\Forward;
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
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollOptionId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use InvalidArgumentException;

/**
 * Messages: the envelope, the content and service events.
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

    public function __construct(
        private UserMapper $users,
        private TextMapper $text,
        private FileMapper $files,
        private KeyboardMapper $keyboards,
        private MediaMapper $media,
        private PollMapper $polls,
        private PaymentMapper $payments,
        private Normalizer $normalizer,
    ) {}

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
            date: UserMapper::date($message->date),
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
            hasProtectedContent: $message->hasProtectedContent ?? false,
            isFromOffline: $message->isFromOffline ?? false,
            keyboard: $keyboard,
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
            default => throw MappingException::because(sprintf('Unexpected message type %s.', $message::class)),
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
        if ($message->replyToMessage === null && $message->quote === null) {
            return null;
        }

        return new Reply(
            $message->replyToMessage === null ? null : $this->message($message->replyToMessage),
            $message->quote === null ? null : new Quote(
                $this->text->formatted($message->quote->text, $message->quote->entities),
                $message->quote->position,
                $message->quote->isManual ?? false,
            ),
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
            default => throw MappingException::because(sprintf('Unexpected message origin %s.', $origin::class)),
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
            $message->invoice !== null => $this->payments->invoice($message->invoice),
            $message->contact !== null => new Content\Contact(
                $message->contact->phoneNumber,
                $message->contact->firstName,
                $message->contact->lastName,
                $message->contact->userId === null ? null : new UserId($message->contact->userId),
                $message->contact->vcard,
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
            default => null,
        };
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
