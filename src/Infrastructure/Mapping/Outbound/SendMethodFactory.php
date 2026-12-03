<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ReplyMarkup;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\PlaceProvider;
use EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral\EphemeralMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\LinkPreviewOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\RichText;
use EugeneErg\TelegramBotApiClient\Domain\Message\SuggestedPost\SuggestedPost;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Domain\Widget\SharedWidgetMessage;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use InvalidArgumentException;
use LogicException;
use ReflectionClass;

/**
 * Builds the Bot API method that sends the given content.
 *
 * @internal
 */
final readonly class SendMethodFactory
{
    public function __construct(
        private UserMapper $users,
        private TextMapper $texts,
        private FileMapper $files,
        private KeyboardMapper $keyboards,
        private InvoiceMapper $invoices,
    ) {}

    /**
     * @return MethodInterface<W\Message>
     */
    public function send(Outgoing\OutgoingContent $content, ChatReference $to, ?ReplyMarkup $markup, Outgoing\SendOptions $options): MethodInterface
    {
        match (true) {
            $content instanceof Outgoing\PaidMediaMessage => UnsupportedOptions::reject($options, 'Paid media', UnsupportedOptions::EFFECT),
            $content instanceof Outgoing\ChecklistMessage => UnsupportedOptions::reject($options, 'A checklist', UnsupportedOptions::PAID_BROADCAST, UnsupportedOptions::THREAD),
            $content instanceof Outgoing\InvoiceMessage,
            $content instanceof Outgoing\DeepLinkedInvoiceMessage => UnsupportedOptions::reject($options, 'An invoice', UnsupportedOptions::BUSINESS_CONNECTION),
            default => null,
        };

        $common = [
            'chatId' => $this->users->chat($to),
            'businessConnectionId' => $options->businessConnectionId?->value,
            'messageThreadId' => $options->threadId?->value,
            'disableNotification' => Flag::orNull($options->silent),
            'protectContent' => Flag::orNull($options->protectContent),
            'allowPaidBroadcast' => Flag::orNull($options->allowPaidBroadcast),
            'messageEffectId' => $options->effect?->value,
            'replyParameters' => $options->replyTo === null ? null : $this->replyParameters($options->replyTo),
            'replyMarkup' => $markup === null ? null : $this->keyboards->markup($markup),
        ];

        if ($options->ephemeral !== null && !self::canBeEphemeral($content)) {
            UnsupportedOptions::reject($options, (new ReflectionClass($content))->getShortName(), UnsupportedOptions::EPHEMERAL);
        }

        if ($content instanceof WidgetMessage || $content instanceof SharedWidgetMessage) {
            UnsupportedOptions::reject($options, 'A widget', UnsupportedOptions::BUSINESS_CONNECTION, UnsupportedOptions::DIRECT_MESSAGES_TOPIC, UnsupportedOptions::SUGGESTED_POST);
        }

        if ($content instanceof Outgoing\PollMessage || $content instanceof Outgoing\GameMessage || $content instanceof Outgoing\ChecklistMessage) {
            UnsupportedOptions::reject($options, (new ReflectionClass($content))->getShortName(), UnsupportedOptions::DIRECT_MESSAGES_TOPIC, UnsupportedOptions::SUGGESTED_POST);
        }

        $direct = $this->direct($options);
        $ephemeral = ['ephemeralMessageParameters' => $options->ephemeral === null ? null : new W\EphemeralMessageParameters(
            $options->ephemeral->receiver?->value,
            $options->ephemeral->callbackQuery?->value,
            Flag::orNull($options->ephemeral->replaceCallbackMessage),
        )];

        return match (true) {
            $content instanceof Outgoing\TextMessage => new M\SendMessage(...[
                ...$this->texts->text($content->text),
                'linkPreviewOptions' => $content->linkPreview === null ? null : $this->linkPreview($content->linkPreview),
                ...$common,
                ...$direct,
                ...$ephemeral,
            ]),
            $content instanceof Outgoing\PhotoMessage => new M\SendPhoto(...[
                'photo' => $this->files->source($content->photo),
                ...$this->caption($content->caption),
                'showCaptionAboveMedia' => Flag::orNull($content->captionAboveMedia),
                'hasSpoiler' => Flag::orNull($content->hasSpoiler),
                ...$common,
                ...$direct,
                ...$ephemeral,
            ]),
            $content instanceof Outgoing\LivePhotoMessage => new M\SendLivePhoto(...[
                'livePhoto' => $this->files->source($content->video),
                'photo' => $this->files->source($content->photo),
                ...$this->caption($content->caption),
                'showCaptionAboveMedia' => Flag::orNull($content->captionAboveMedia),
                'hasSpoiler' => Flag::orNull($content->hasSpoiler),
                ...$common,
                ...$direct,
                ...$ephemeral,
            ]),
            $content instanceof Outgoing\VideoMessage => new M\SendVideo(...[
                'video' => $this->files->source($content->video),
                'duration' => $content->duration?->seconds,
                'width' => $content->width,
                'height' => $content->height,
                'thumbnail' => $this->files->optionalUpload($content->thumbnail),
                'cover' => $content->cover === null ? null : $this->files->source($content->cover),
                'startTimestamp' => $content->startAt?->seconds,
                ...$this->caption($content->caption),
                'showCaptionAboveMedia' => Flag::orNull($content->captionAboveMedia),
                'hasSpoiler' => Flag::orNull($content->hasSpoiler),
                'supportsStreaming' => Flag::orNull($content->supportsStreaming),
                ...$common,
                ...$direct,
                ...$ephemeral,
            ]),
            $content instanceof Outgoing\AnimationMessage => new M\SendAnimation(...[
                'animation' => $this->files->source($content->animation),
                'duration' => $content->duration?->seconds,
                'width' => $content->width,
                'height' => $content->height,
                'thumbnail' => $this->files->optionalUpload($content->thumbnail),
                ...$this->caption($content->caption),
                'showCaptionAboveMedia' => Flag::orNull($content->captionAboveMedia),
                'hasSpoiler' => Flag::orNull($content->hasSpoiler),
                ...$common,
                ...$direct,
                ...$ephemeral,
            ]),
            $content instanceof Outgoing\AudioMessage => new M\SendAudio(...[
                'audio' => $this->files->source($content->audio),
                ...$this->caption($content->caption),
                'duration' => $content->duration?->seconds,
                'performer' => $content->performer,
                'title' => $content->title,
                'thumbnail' => $this->files->optionalUpload($content->thumbnail),
                ...$common,
                ...$direct,
                ...$ephemeral,
            ]),
            $content instanceof Outgoing\DocumentMessage => new M\SendDocument(...[
                'document' => $this->files->source($content->document),
                'thumbnail' => $this->files->optionalUpload($content->thumbnail),
                ...$this->caption($content->caption),
                'disableContentTypeDetection' => Flag::orNull($content->disableContentTypeDetection),
                ...$common,
                ...$direct,
                ...$ephemeral,
            ]),
            $content instanceof Outgoing\VoiceMessage => new M\SendVoice(...[
                'voice' => $this->files->source($content->voice),
                ...$this->caption($content->caption),
                'duration' => $content->duration?->seconds,
                ...$common,
                ...$direct,
                ...$ephemeral,
            ]),
            $content instanceof Outgoing\VideoNoteMessage => new M\SendVideoNote(...[
                'videoNote' => $this->files->source($content->videoNote),
                'duration' => $content->duration?->seconds,
                'length' => $content->length,
                'thumbnail' => $this->files->optionalUpload($content->thumbnail),
                ...$common,
                ...$direct,
                ...$ephemeral,
            ]),
            $content instanceof Outgoing\StickerMessage => new M\SendSticker(...[
                'sticker' => $this->files->source($content->sticker),
                'emoji' => $content->emoji,
                ...$common,
                ...$direct,
                ...$ephemeral,
            ]),
            $content instanceof Outgoing\LocationMessage => new M\SendLocation(...[
                'latitude' => $content->point->latitude,
                'longitude' => $content->point->longitude,
                'horizontalAccuracy' => $content->horizontalAccuracy,
                'livePeriod' => $content->livePeriod?->seconds,
                'heading' => $content->heading,
                'proximityAlertRadius' => $content->proximityAlertRadius,
                ...$common,
                ...$direct,
                ...$ephemeral,
            ]),
            $content instanceof Outgoing\VenueMessage => new M\SendVenue(...[
                'latitude' => $content->point->latitude,
                'longitude' => $content->point->longitude,
                'title' => $content->title,
                'address' => $content->address,
                ...$this->places($content),
                ...$common,
                ...$direct,
                ...$ephemeral,
            ]),
            $content instanceof Outgoing\ContactMessage => new M\SendContact(...[
                'phoneNumber' => $content->phoneNumber,
                'firstName' => $content->firstName,
                'lastName' => $content->lastName,
                'vcard' => $content->vcard,
                ...$common,
                ...$direct,
                ...$ephemeral,
            ]),
            $content instanceof Outgoing\PollMessage => new M\SendPoll(...[
                ...$this->poll($content),
                ...$common,
            ]),
            $content instanceof Outgoing\PaidMediaMessage => new M\SendPaidMedia(...[
                'chatId' => $common['chatId'],
                'businessConnectionId' => $common['businessConnectionId'],
                'messageThreadId' => $common['messageThreadId'],
                'starCount' => $content->stars,
                'media' => array_map($this->paidMedia(...), $content->items),
                'payload' => $content->payload,
                ...$this->caption($content->caption),
                'showCaptionAboveMedia' => Flag::orNull($content->captionAboveMedia),
                'disableNotification' => $common['disableNotification'],
                'protectContent' => $common['protectContent'],
                'allowPaidBroadcast' => $common['allowPaidBroadcast'],
                'replyParameters' => $common['replyParameters'],
                'replyMarkup' => $common['replyMarkup'],
                ...$direct,
            ]),
            $content instanceof Outgoing\ChecklistMessage => new M\SendChecklist(
                businessConnectionId: $options->businessConnectionId->value ?? throw new InvalidArgumentException('Checklists are sent only on behalf of a business account.'),
                chatId: $common['chatId'],
                checklist: $this->checklist($content),
                disableNotification: $common['disableNotification'],
                protectContent: $common['protectContent'],
                messageEffectId: $common['messageEffectId'],
                replyParameters: $common['replyParameters'],
                replyMarkup: $markup === null ? null : $this->inlineOnly($markup, 'A checklist'),
            ),
            $content instanceof Outgoing\GameMessage => new M\SendGame(...[
                ...$common,
                'gameShortName' => $content->shortName,
                'replyMarkup' => $markup === null ? null : $this->inlineOnly($markup, 'A game'),
            ]),
            $content instanceof Outgoing\InvoiceMessage,
            $content instanceof Outgoing\DeepLinkedInvoiceMessage => $this->invoice($content, $to, $markup, $options),
            $content instanceof Rich\RichMessage => new M\SendRichMessage(...[
                ...$common,
                ...$direct,
                ...$ephemeral,
                'richMessage' => $this->richMessage($content),
            ]),
            $content instanceof WidgetMessage, $content instanceof SharedWidgetMessage => $this->widgetMethod($content, $common),
            $content instanceof Outgoing\DiceMessage => new M\SendDice(...[
                'emoji' => $content->emoji->value,
                ...$common,
                ...$direct,
            ]),
            default => throw new LogicException(sprintf('Unsupported outgoing content %s.', $content::class)),
        };
    }

    /**
     * @param array{chatId: int|string, businessConnectionId: ?string, messageThreadId: ?int, disableNotification: ?bool, protectContent: ?bool, allowPaidBroadcast: ?bool, messageEffectId: ?string, replyParameters: ?W\ReplyParameters, replyMarkup: W\InlineKeyboardMarkup|W\ReplyKeyboardMarkup|W\ReplyKeyboardRemove|W\ForceReply|null} $common
     */
    private function widgetMethod(WidgetMessage|SharedWidgetMessage $widget, array $common): M\SendWidget|M\SendSharedWidget
    {
        $delivery = [
            'chatId' => $common['chatId'],
            'messageThreadId' => $common['messageThreadId'],
            'disableNotification' => $common['disableNotification'],
            'protectContent' => $common['protectContent'],
            'allowPaidBroadcast' => $common['allowPaidBroadcast'],
            'messageEffectId' => $common['messageEffectId'],
            'replyParameters' => $common['replyParameters'],
            'replyMarkup' => $common['replyMarkup'],
        ];

        return $widget instanceof WidgetMessage
            ? new M\SendWidget(...[...$this->widget($widget), ...$delivery])
            : new M\SendSharedWidget(...[...$this->sharedWidget($widget), ...$delivery]);
    }

    /**
     * @return array{html: string, width: ?int, height: ?int, publicData: ?string, chatData: ?string, caption?: string, parseMode?: string, captionEntities?: list<W\MessageEntity>, showCaptionAboveMedia: ?bool, allowQueries: ?bool, isShared: ?bool}
     */
    public function widget(WidgetMessage $widget): array
    {
        return [
            'html' => $widget->html,
            'width' => $widget->width,
            'height' => $widget->height,
            'publicData' => $widget->publicData,
            'chatData' => $widget->chatData,
            ...$this->caption($widget->caption),
            'showCaptionAboveMedia' => Flag::orNull($widget->captionAboveMedia),
            'allowQueries' => Flag::orNull($widget->allowQueries),
            'isShared' => Flag::orNull($widget->shared),
        ];
    }

    /**
     * @return array{widgetId: string, chatData: ?string, caption?: string, parseMode?: string, captionEntities?: list<W\MessageEntity>, showCaptionAboveMedia: ?bool}
     */
    public function sharedWidget(SharedWidgetMessage $widget): array
    {
        return [
            'widgetId' => $widget->widget->value,
            'chatData' => $widget->chatData,
            ...$this->caption($widget->caption),
            'showCaptionAboveMedia' => Flag::orNull($widget->captionAboveMedia),
        ];
    }

    /**
     * @return array{directMessagesTopicId: ?int, suggestedPostParameters: ?W\SuggestedPostParameters}
     */
    private function direct(Outgoing\SendOptions $options): array
    {
        return [
            'directMessagesTopicId' => $options->directMessagesTopic?->value,
            'suggestedPostParameters' => $options->suggestedPost === null ? null : $this->suggestedPost($options->suggestedPost),
        ];
    }

    private function suggestedPost(SuggestedPost $post): W\SuggestedPostParameters
    {
        return new W\SuggestedPostParameters(
            $post->price === null ? null : new W\SuggestedPostPrice($post->price->getCurrency()->getCode(), (int) $post->price->getAmount()),
            $post->publishAt?->getTimestamp(),
        );
    }

    private static function canBeEphemeral(Outgoing\OutgoingContent $content): bool
    {
        return $content instanceof Outgoing\TextMessage
            || $content instanceof Outgoing\PhotoMessage
            || $content instanceof Outgoing\VideoMessage
            || $content instanceof Outgoing\LivePhotoMessage
            || $content instanceof Outgoing\AnimationMessage
            || $content instanceof Outgoing\AudioMessage
            || $content instanceof Outgoing\DocumentMessage
            || $content instanceof Outgoing\VoiceMessage
            || $content instanceof Outgoing\VideoNoteMessage
            || $content instanceof Outgoing\StickerMessage
            || $content instanceof Outgoing\LocationMessage
            || $content instanceof Outgoing\VenueMessage
            || $content instanceof Outgoing\ContactMessage
            || $content instanceof Rich\RichMessage;
    }

    private function invoice(Outgoing\InvoiceMessage|Outgoing\DeepLinkedInvoiceMessage $content, ChatReference $to, ?ReplyMarkup $markup, Outgoing\SendOptions $options): M\SendInvoice
    {
        return new M\SendInvoice(...[
            ...$this->invoices->parameters($content->invoice),
            'startParameter' => $content instanceof Outgoing\DeepLinkedInvoiceMessage ? $content->startParameter->value : null,
            'chatId' => $this->users->chat($to),
            'messageThreadId' => $options->threadId?->value,
            'disableNotification' => Flag::orNull($options->silent),
            'protectContent' => Flag::orNull($options->protectContent),
            'allowPaidBroadcast' => Flag::orNull($options->allowPaidBroadcast),
            'messageEffectId' => $options->effect?->value,
            'replyParameters' => $options->replyTo === null ? null : $this->replyParameters($options->replyTo),
            'replyMarkup' => $markup === null ? null : $this->inlineOnly($markup, 'An invoice'),
            ...$this->direct($options),
        ]);
    }

    public function checklist(Outgoing\ChecklistMessage $checklist): W\InputChecklist
    {
        $title = $this->texts->text($checklist->title);

        return new W\InputChecklist(
            title: $title['text'],
            parseMode: $title['parseMode'],
            titleEntities: $title['entities'],
            tasks: array_map(function (Outgoing\ChecklistItem $task): W\InputChecklistTask {
                $text = $this->texts->text($task->text);

                return new W\InputChecklistTask($task->id->value, $text['text'], $text['parseMode'], $text['entities']);
            }, $checklist->tasks),
            othersCanAddTasks: Flag::orNull($checklist->othersCanAddTasks),
            othersCanMarkTasksAsDone: Flag::orNull($checklist->othersCanMarkTasksAsDone),
        );
    }

    private function inlineOnly(ReplyMarkup $markup, string $what): W\InlineKeyboardMarkup
    {
        return $markup instanceof InlineKeyboard
            ? $this->keyboards->inlineKeyboard($markup)
            : throw new InvalidArgumentException(sprintf('%s can only have an inline keyboard.', $what));
    }

    private function paidMedia(Outgoing\PaidMediaFile $item): W\InputPaidMediaPhoto|W\InputPaidMediaVideo|W\InputPaidMediaLivePhoto
    {
        return match (true) {
            $item instanceof Outgoing\PaidLivePhoto => new W\InputPaidMediaLivePhoto($this->files->source($item->video), $this->files->source($item->photo)),
            $item instanceof Outgoing\PaidPhoto => new W\InputPaidMediaPhoto($this->files->source($item->photo)),
            $item instanceof Outgoing\PaidVideo => new W\InputPaidMediaVideo(
                media: $this->files->source($item->video),
                thumbnail: $this->files->optionalUpload($item->thumbnail),
                cover: $item->cover === null ? null : $this->files->source($item->cover),
                startTimestamp: $item->startAt?->seconds,
                width: $item->width,
                height: $item->height,
                duration: $item->duration?->seconds,
                supportsStreaming: Flag::orNull($item->supportsStreaming),
            ),
            default => throw new LogicException(sprintf('Unsupported paid media %s.', $item::class)),
        };
    }

    public function album(Outgoing\Album $album, ChatReference $to, Outgoing\SendOptions $options): M\SendMediaGroup
    {
        UnsupportedOptions::reject($options, 'An album', UnsupportedOptions::EPHEMERAL, UnsupportedOptions::SUGGESTED_POST);

        return new M\SendMediaGroup(
            chatId: $this->users->chat($to),
            media: array_map($this->albumItem(...), $album->items),
            businessConnectionId: $options->businessConnectionId?->value,
            messageThreadId: $options->threadId?->value,
            disableNotification: Flag::orNull($options->silent),
            protectContent: Flag::orNull($options->protectContent),
            allowPaidBroadcast: Flag::orNull($options->allowPaidBroadcast),
            messageEffectId: $options->effect?->value,
            replyParameters: $options->replyTo === null ? null : $this->replyParameters($options->replyTo),
            directMessagesTopicId: $options->directMessagesTopic?->value,
        );
    }

    public function forward(ChatMessage $message, ChatReference $to, Outgoing\SendOptions $options, ?Duration $videoStartAt = null): M\ForwardMessage
    {
        UnsupportedOptions::reject($options, 'A forwarded message', UnsupportedOptions::REPLY_TO, UnsupportedOptions::PAID_BROADCAST, UnsupportedOptions::BUSINESS_CONNECTION, UnsupportedOptions::EPHEMERAL);

        return new M\ForwardMessage(
            chatId: $this->users->chat($to),
            fromChatId: $this->users->chat($message->chat),
            messageId: $message->messageId->value,
            messageThreadId: $options->threadId?->value,
            disableNotification: Flag::orNull($options->silent),
            protectContent: Flag::orNull($options->protectContent),
            messageEffectId: $options->effect?->value,
            directMessagesTopicId: $options->directMessagesTopic?->value,
            suggestedPostParameters: $options->suggestedPost === null ? null : $this->suggestedPost($options->suggestedPost),
            videoStartTimestamp: $videoStartAt?->seconds,
        );
    }

    public function copy(ChatMessage $message, ChatReference $to, ?MessageText $caption, ?ReplyMarkup $markup, Outgoing\SendOptions $options, ?Duration $videoStartAt = null): M\CopyMessage
    {
        UnsupportedOptions::reject($options, 'A copied message', UnsupportedOptions::BUSINESS_CONNECTION, UnsupportedOptions::EPHEMERAL);

        return new M\CopyMessage(...[
            'chatId' => $this->users->chat($to),
            'fromChatId' => $this->users->chat($message->chat),
            'messageId' => $message->messageId->value,
            ...$this->caption($caption),
            'messageThreadId' => $options->threadId?->value,
            'disableNotification' => Flag::orNull($options->silent),
            'protectContent' => Flag::orNull($options->protectContent),
            'allowPaidBroadcast' => Flag::orNull($options->allowPaidBroadcast),
            'messageEffectId' => $options->effect?->value,
            'replyParameters' => $options->replyTo === null ? null : $this->replyParameters($options->replyTo),
            'replyMarkup' => $markup === null ? null : $this->keyboards->markup($markup),
            'videoStartTimestamp' => $videoStartAt?->seconds,
            ...$this->direct($options),
        ]);
    }

    public function linkPreview(LinkPreviewOptions $options): W\LinkPreviewOptions
    {
        return new W\LinkPreviewOptions(
            Flag::orNull($options->disabled),
            $options->url?->value,
            Flag::orNull($options->preferSmallMedia),
            Flag::orNull($options->preferLargeMedia),
            Flag::orNull($options->showAboveText),
        );
    }

    /**
     * @return array{caption?: string, parseMode?: string, captionEntities?: list<W\MessageEntity>}
     */
    public function caption(?MessageText $caption): array
    {
        if ($caption === null) {
            return [];
        }

        $text = $this->texts->text($caption);

        return array_filter([
            'caption' => $text['text'],
            'parseMode' => $text['parseMode'],
            'captionEntities' => $text['entities'],
        ], static fn(mixed $value): bool => $value !== null);
    }

    public function richMessage(Rich\RichMessage $message, bool $draft = false): W\InputRichMessage
    {
        return new W\InputRichMessage(...[
            ...match ($message->format) {
                Rich\RichFormat::Html => ['html' => $message->source],
                Rich\RichFormat::Markdown => ['markdown' => $message->source],
                Rich\RichFormat::Blocks => ['blocks' => (new RichBlockMapper($this->users, $this->richMedia(...)))->blocks($message->blocks, $draft)],
            },
            'media' => $message->media === [] ? null : array_map(
                fn(Rich\RichMedia $item): W\InputRichMessageMedia => new W\InputRichMessageMedia($item->id, $this->richMedia($item->media)),
                $message->media,
            ),
            'isRtl' => Flag::orNull($message->rightToLeft),
            'skipEntityDetection' => $message->detectEntities ? null : true,
        ]);
    }

    private function richMedia(
        Outgoing\PhotoMessage|Outgoing\VideoMessage|Outgoing\AnimationMessage|Outgoing\AudioMessage|Outgoing\DocumentMessage|Outgoing\VoiceMessage $media,
    ): W\InputMediaPhoto|W\InputMediaVideo|W\InputMediaAnimation|W\InputMediaAudio|W\InputMediaDocument|W\InputMediaVoiceNote {
        return match (true) {
            $media instanceof Outgoing\AnimationMessage => $this->animation($media),
            $media instanceof Outgoing\VoiceMessage => new W\InputMediaVoiceNote($this->files->source($media->voice), duration: $media->duration?->seconds),
            $media instanceof Outgoing\PhotoMessage => $this->photoMedia($media),
            $media instanceof Outgoing\VideoMessage => $this->videoMedia($media),
            $media instanceof Outgoing\AudioMessage => $this->audioMedia($media),
            $media instanceof Outgoing\DocumentMessage => $this->documentMedia($media),
        };
    }

    /**
     * New media of a message (editMessageMedia).
     */
    public function media(Outgoing\PhotoMessage|Outgoing\VideoMessage|Outgoing\LivePhotoMessage|Outgoing\AnimationMessage|Outgoing\AudioMessage|Outgoing\DocumentMessage $media): W\InputMediaPhoto|W\InputMediaVideo|W\InputMediaLivePhoto|W\InputMediaAnimation|W\InputMediaAudio|W\InputMediaDocument
    {
        return $media instanceof Outgoing\AnimationMessage ? $this->animation($media) : $this->albumItem($media);
    }

    private function albumItem(Outgoing\PhotoMessage|Outgoing\VideoMessage|Outgoing\LivePhotoMessage|Outgoing\AudioMessage|Outgoing\DocumentMessage $item): W\InputMediaPhoto|W\InputMediaVideo|W\InputMediaLivePhoto|W\InputMediaAudio|W\InputMediaDocument
    {
        return match (true) {
            $item instanceof Outgoing\LivePhotoMessage => $this->livePhotoMedia($item),
            $item instanceof Outgoing\PhotoMessage => $this->photoMedia($item),
            $item instanceof Outgoing\VideoMessage => $this->videoMedia($item),
            $item instanceof Outgoing\AudioMessage => $this->audioMedia($item),
            $item instanceof Outgoing\DocumentMessage => $this->documentMedia($item),
        };
    }

    private function livePhotoMedia(Outgoing\LivePhotoMessage $live): W\InputMediaLivePhoto
    {
        return new W\InputMediaLivePhoto(...[
            'media' => $this->files->source($live->video),
            'photo' => $this->files->source($live->photo),
            ...$this->caption($live->caption),
            'showCaptionAboveMedia' => Flag::orNull($live->captionAboveMedia),
            'hasSpoiler' => Flag::orNull($live->hasSpoiler),
        ]);
    }

    private function photoMedia(Outgoing\PhotoMessage $photo): W\InputMediaPhoto
    {
        return new W\InputMediaPhoto(...[
            'media' => $this->files->source($photo->photo),
            ...$this->caption($photo->caption),
            'showCaptionAboveMedia' => Flag::orNull($photo->captionAboveMedia),
            'hasSpoiler' => Flag::orNull($photo->hasSpoiler),
        ]);
    }

    private function videoMedia(Outgoing\VideoMessage $video): W\InputMediaVideo
    {
        return new W\InputMediaVideo(...[
            'media' => $this->files->source($video->video),
            'thumbnail' => $this->files->optionalUpload($video->thumbnail),
            'cover' => $video->cover === null ? null : $this->files->source($video->cover),
            'startTimestamp' => $video->startAt?->seconds,
            ...$this->caption($video->caption),
            'showCaptionAboveMedia' => Flag::orNull($video->captionAboveMedia),
            'width' => $video->width,
            'height' => $video->height,
            'duration' => $video->duration?->seconds,
            'supportsStreaming' => Flag::orNull($video->supportsStreaming),
            'hasSpoiler' => Flag::orNull($video->hasSpoiler),
        ]);
    }

    private function audioMedia(Outgoing\AudioMessage $audio): W\InputMediaAudio
    {
        return new W\InputMediaAudio(...[
            'media' => $this->files->source($audio->audio),
            'thumbnail' => $this->files->optionalUpload($audio->thumbnail),
            ...$this->caption($audio->caption),
            'duration' => $audio->duration?->seconds,
            'performer' => $audio->performer,
            'title' => $audio->title,
        ]);
    }

    private function documentMedia(Outgoing\DocumentMessage $document): W\InputMediaDocument
    {
        return new W\InputMediaDocument(...[
            'media' => $this->files->source($document->document),
            'thumbnail' => $this->files->optionalUpload($document->thumbnail),
            ...$this->caption($document->caption),
            'disableContentTypeDetection' => Flag::orNull($document->disableContentTypeDetection),
        ]);
    }

    /**
     * @return array{question: string, questionParseMode: ?string, questionEntities: ?list<W\MessageEntity>, options: list<W\InputPollOption>, isAnonymous: ?bool, type: string, allowsMultipleAnswers: ?bool, allowsRevoting: ?bool, shuffleOptions: ?bool, allowAddingOptions: ?bool, hideResultsUntilCloses: ?bool, membersOnly: ?bool, countryCodes: ?list<string>, correctOptionIds: ?list<int>, explanation: ?string, explanationParseMode: ?string, explanationEntities: ?list<W\MessageEntity>, explanationMedia: (W\InputMediaAnimation|W\InputMediaAudio|W\InputMediaDocument|W\InputMediaLivePhoto|W\InputMediaLocation|W\InputMediaPhoto|W\InputMediaVenue|W\InputMediaVideo)|null, openPeriod: ?int, closeDate: ?int, isClosed: ?bool, description: ?string, descriptionParseMode: ?string, descriptionEntities: ?list<W\MessageEntity>, media: (W\InputMediaAnimation|W\InputMediaAudio|W\InputMediaDocument|W\InputMediaLivePhoto|W\InputMediaLocation|W\InputMediaPhoto|W\InputMediaVenue|W\InputMediaVideo)|null}
     */
    private function poll(Outgoing\PollMessage $poll): array
    {
        $question = $this->texts->text($poll->question);
        $description = $poll->description === null ? null : $this->texts->text($poll->description);
        $explanation = $poll->explanation === null ? null : $this->texts->text($poll->explanation);

        return [
            'question' => $question['text'],
            'questionParseMode' => $question['parseMode'],
            'questionEntities' => $question['entities'],
            'options' => array_map(function (Outgoing\PollChoice $choice): W\InputPollOption {
                $text = $this->texts->text($choice->text);

                return new W\InputPollOption(
                    $text['text'],
                    $text['parseMode'],
                    $text['entities'],
                    $choice->media === null ? null : $this->pollChoiceMedia($choice->media),
                );
            }, $poll->options),
            'isAnonymous' => $poll->isAnonymous ? null : false,
            'type' => $poll->kind->value,
            'allowsMultipleAnswers' => Flag::orNull($poll->allowsMultipleAnswers),
            'allowsRevoting' => $poll->allowsRevoting,
            'shuffleOptions' => Flag::orNull($poll->shuffleOptions),
            'allowAddingOptions' => Flag::orNull($poll->allowsAddingOptions),
            'hideResultsUntilCloses' => Flag::orNull($poll->hidesResultsUntilClosed),
            'membersOnly' => Flag::orNull($poll->membersOnly),
            'countryCodes' => $poll->countryCodes === [] ? null : $poll->countryCodes,
            'correctOptionIds' => $poll->correctOptions === [] ? null : $poll->correctOptions,
            'explanation' => $explanation['text'] ?? null,
            'explanationParseMode' => $explanation['parseMode'] ?? null,
            'explanationEntities' => $explanation['entities'] ?? null,
            'explanationMedia' => $poll->explanationMedia === null ? null : $this->pollMedia($poll->explanationMedia),
            'openPeriod' => $poll->closing instanceof Duration ? $poll->closing->seconds : null,
            'closeDate' => $poll->closing instanceof DateTimeImmutable ? $poll->closing->getTimestamp() : null,
            'isClosed' => Flag::orNull($poll->isClosed),
            'description' => $description['text'] ?? null,
            'descriptionParseMode' => $description['parseMode'] ?? null,
            'descriptionEntities' => $description['entities'] ?? null,
            'media' => $poll->media === null ? null : $this->pollMedia($poll->media),
        ];
    }

    private function pollMedia(Outgoing\PollMedia $media): W\InputMediaAnimation|W\InputMediaAudio|W\InputMediaDocument|W\InputMediaLivePhoto|W\InputMediaLocation|W\InputMediaPhoto|W\InputMediaVenue|W\InputMediaVideo
    {
        return match (true) {
            $media instanceof Outgoing\LivePhotoMessage,
            $media instanceof Outgoing\PhotoMessage,
            $media instanceof Outgoing\VideoMessage,
            $media instanceof Outgoing\AudioMessage,
            $media instanceof Outgoing\DocumentMessage => $this->albumItem($media),
            $media instanceof Outgoing\AnimationMessage => $this->animation($media),
            $media instanceof Outgoing\LocationMessage => $this->locationMedia($media),
            $media instanceof Outgoing\VenueMessage => $this->venueMedia($media),
            default => throw new LogicException(sprintf('Unsupported poll media %s.', $media::class)),
        };
    }

    private function pollChoiceMedia(Outgoing\PollChoiceMedia $media): W\InputMediaAnimation|W\InputMediaLink|W\InputMediaLivePhoto|W\InputMediaLocation|W\InputMediaPhoto|W\InputMediaSticker|W\InputMediaVenue|W\InputMediaVideo
    {
        return match (true) {
            $media instanceof Outgoing\LivePhotoMessage => $this->livePhotoMedia($media),
            $media instanceof Outgoing\PhotoMessage => $this->photoMedia($media),
            $media instanceof Outgoing\VideoMessage => $this->videoMedia($media),
            $media instanceof Outgoing\AnimationMessage => $this->animation($media),
            $media instanceof Outgoing\LocationMessage => $this->locationMedia($media),
            $media instanceof Outgoing\VenueMessage => $this->venueMedia($media),
            $media instanceof Outgoing\StickerMessage => new W\InputMediaSticker($this->files->source($media->sticker), $media->emoji),
            $media instanceof Outgoing\LinkAttachment => new W\InputMediaLink($media->url->value),
            default => throw new LogicException(sprintf('Unsupported poll option media %s.', $media::class)),
        };
    }

    private function animation(Outgoing\AnimationMessage $animation): W\InputMediaAnimation
    {
        return new W\InputMediaAnimation(...[
            'media' => $this->files->source($animation->animation),
            'thumbnail' => $this->files->optionalUpload($animation->thumbnail),
            ...$this->caption($animation->caption),
            'showCaptionAboveMedia' => Flag::orNull($animation->captionAboveMedia),
            'width' => $animation->width,
            'height' => $animation->height,
            'duration' => $animation->duration?->seconds,
            'hasSpoiler' => Flag::orNull($animation->hasSpoiler),
        ]);
    }

    private function locationMedia(Outgoing\LocationMessage $location): W\InputMediaLocation
    {
        return new W\InputMediaLocation($location->point->latitude, $location->point->longitude, $location->horizontalAccuracy);
    }

    private function venueMedia(Outgoing\VenueMessage $venue): W\InputMediaVenue
    {
        return new W\InputMediaVenue(...[
            'latitude' => $venue->point->latitude,
            'longitude' => $venue->point->longitude,
            'title' => $venue->title,
            'address' => $venue->address,
            ...$this->places($venue),
        ]);
    }

    private function replyParameters(Outgoing\ReplyTo $replyTo): W\ReplyParameters
    {
        $quote = $replyTo->quote instanceof MessageText ? $this->texts->text($replyTo->quote) : null;
        $rich = $replyTo->quote instanceof RichText ? (new RichBlockMapper($this->users, $this->richMedia(...)))->text($replyTo->quote) : null;
        $target = $replyTo->message;

        return new W\ReplyParameters(
            messageId: match (true) {
                $target instanceof ChatMessage => $target->messageId->value,
                $target instanceof EphemeralMessageId => null,
                default => $target->value,
            },
            chatId: $target instanceof ChatMessage ? $this->users->chat($target->chat) : null,
            ephemeralMessageId: $target instanceof EphemeralMessageId ? $target->value : null,
            allowSendingWithoutReply: Flag::orNull($replyTo->allowWithoutReply),
            quote: $quote['text'] ?? null,
            quoteParseMode: $quote['parseMode'] ?? null,
            quoteEntities: $quote['entities'] ?? null,
            quoteRichTexts: $rich === null ? null : (is_array($rich) ? $rich : [$rich]),
            quotePosition: $replyTo->quotePosition,
            checklistTaskId: $replyTo->checklistTask?->value,
            pollOptionId: $replyTo->pollOption?->value,
        );
    }

    /**
     * @return array{foursquareId: ?string, foursquareType: ?string, googlePlaceId: ?string, googlePlaceType: ?string}
     */
    public function places(Outgoing\VenueMessage $venue): array
    {
        $foursquare = null;
        $google = null;

        foreach ($venue->places as $place) {
            match ($place->provider) {
                PlaceProvider::Foursquare => $foursquare = $place,
                PlaceProvider::GooglePlaces => $google = $place,
            };
        }

        return [
            'foursquareId' => $foursquare?->id,
            'foursquareType' => $foursquare?->type,
            'googlePlaceId' => $google?->id,
            'googlePlaceType' => $google?->type,
        ];
    }
}
