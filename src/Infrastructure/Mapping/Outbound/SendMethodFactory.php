<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ReplyMarkup;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\PlaceProvider;
use EugeneErg\TelegramBotApiClient\Domain\Message\LinkPreviewOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use LogicException;

/**
 * Builds the Bot API method that sends the given content.
 */
final readonly class SendMethodFactory
{
    public function __construct(
        private UserMapper $users,
        private TextMapper $texts,
        private FileMapper $files,
        private KeyboardMapper $keyboards,
    ) {}

    /**
     * @return MethodInterface<W\Message>
     */
    public function send(Outgoing\OutgoingContent $content, ChatReference $to, ?ReplyMarkup $markup, Outgoing\SendOptions $options): MethodInterface
    {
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

        return match (true) {
            $content instanceof Outgoing\TextMessage => new M\SendMessage(...[
                ...$this->texts->text($content->text),
                'linkPreviewOptions' => $content->linkPreview === null ? null : $this->linkPreview($content->linkPreview),
                ...$common,
            ]),
            $content instanceof Outgoing\PhotoMessage => new M\SendPhoto(...[
                'photo' => $this->files->source($content->photo),
                ...$this->caption($content->caption),
                'showCaptionAboveMedia' => Flag::orNull($content->captionAboveMedia),
                'hasSpoiler' => Flag::orNull($content->hasSpoiler),
                ...$common,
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
            ]),
            $content instanceof Outgoing\AudioMessage => new M\SendAudio(...[
                'audio' => $this->files->source($content->audio),
                ...$this->caption($content->caption),
                'duration' => $content->duration?->seconds,
                'performer' => $content->performer,
                'title' => $content->title,
                'thumbnail' => $this->files->optionalUpload($content->thumbnail),
                ...$common,
            ]),
            $content instanceof Outgoing\DocumentMessage => new M\SendDocument(...[
                'document' => $this->files->source($content->document),
                'thumbnail' => $this->files->optionalUpload($content->thumbnail),
                ...$this->caption($content->caption),
                'disableContentTypeDetection' => Flag::orNull($content->disableContentTypeDetection),
                ...$common,
            ]),
            $content instanceof Outgoing\VoiceMessage => new M\SendVoice(...[
                'voice' => $this->files->source($content->voice),
                ...$this->caption($content->caption),
                'duration' => $content->duration?->seconds,
                ...$common,
            ]),
            $content instanceof Outgoing\VideoNoteMessage => new M\SendVideoNote(...[
                'videoNote' => $this->files->source($content->videoNote),
                'duration' => $content->duration?->seconds,
                'length' => $content->length,
                'thumbnail' => $this->files->optionalUpload($content->thumbnail),
                ...$common,
            ]),
            $content instanceof Outgoing\StickerMessage => new M\SendSticker(...[
                'sticker' => $this->files->source($content->sticker),
                'emoji' => $content->emoji,
                ...$common,
            ]),
            $content instanceof Outgoing\LocationMessage => new M\SendLocation(...[
                'latitude' => $content->point->latitude,
                'longitude' => $content->point->longitude,
                'horizontalAccuracy' => $content->horizontalAccuracy,
                'livePeriod' => $content->livePeriod?->seconds,
                'heading' => $content->heading,
                'proximityAlertRadius' => $content->proximityAlertRadius,
                ...$common,
            ]),
            $content instanceof Outgoing\VenueMessage => new M\SendVenue(...[
                'latitude' => $content->point->latitude,
                'longitude' => $content->point->longitude,
                'title' => $content->title,
                'address' => $content->address,
                ...$this->places($content),
                ...$common,
            ]),
            $content instanceof Outgoing\ContactMessage => new M\SendContact(...[
                'phoneNumber' => $content->phoneNumber,
                'firstName' => $content->firstName,
                'lastName' => $content->lastName,
                'vcard' => $content->vcard,
                ...$common,
            ]),
            $content instanceof Outgoing\DiceMessage => new M\SendDice(...[
                'emoji' => $content->emoji->value,
                ...$common,
            ]),
            default => throw new LogicException(sprintf('Unsupported outgoing content %s.', $content::class)),
        };
    }

    public function album(Outgoing\Album $album, ChatReference $to, Outgoing\SendOptions $options): M\SendMediaGroup
    {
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
        );
    }

    public function forward(ChatMessage $message, ChatReference $to, Outgoing\SendOptions $options): M\ForwardMessage
    {
        return new M\ForwardMessage(
            chatId: $this->users->chat($to),
            fromChatId: $this->users->chat($message->chat),
            messageId: $message->messageId->value,
            messageThreadId: $options->threadId?->value,
            disableNotification: Flag::orNull($options->silent),
            protectContent: Flag::orNull($options->protectContent),
            messageEffectId: $options->effect?->value,
        );
    }

    public function copy(ChatMessage $message, ChatReference $to, ?MessageText $caption, ?ReplyMarkup $markup, Outgoing\SendOptions $options): M\CopyMessage
    {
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

    private function albumItem(Outgoing\PhotoMessage|Outgoing\VideoMessage|Outgoing\AudioMessage|Outgoing\DocumentMessage $item): W\InputMediaPhoto|W\InputMediaVideo|W\InputMediaAudio|W\InputMediaDocument
    {
        return match (true) {
            $item instanceof Outgoing\PhotoMessage => new W\InputMediaPhoto(...[
                'media' => $this->files->source($item->photo),
                ...$this->caption($item->caption),
                'showCaptionAboveMedia' => Flag::orNull($item->captionAboveMedia),
                'hasSpoiler' => Flag::orNull($item->hasSpoiler),
            ]),
            $item instanceof Outgoing\VideoMessage => new W\InputMediaVideo(...[
                'media' => $this->files->source($item->video),
                'thumbnail' => $this->files->optionalUpload($item->thumbnail),
                'cover' => $item->cover === null ? null : $this->files->source($item->cover),
                'startTimestamp' => $item->startAt?->seconds,
                ...$this->caption($item->caption),
                'showCaptionAboveMedia' => Flag::orNull($item->captionAboveMedia),
                'width' => $item->width,
                'height' => $item->height,
                'duration' => $item->duration?->seconds,
                'supportsStreaming' => Flag::orNull($item->supportsStreaming),
                'hasSpoiler' => Flag::orNull($item->hasSpoiler),
            ]),
            $item instanceof Outgoing\AudioMessage => new W\InputMediaAudio(...[
                'media' => $this->files->source($item->audio),
                'thumbnail' => $this->files->optionalUpload($item->thumbnail),
                ...$this->caption($item->caption),
                'duration' => $item->duration?->seconds,
                'performer' => $item->performer,
                'title' => $item->title,
            ]),
            $item instanceof Outgoing\DocumentMessage => new W\InputMediaDocument(...[
                'media' => $this->files->source($item->document),
                'thumbnail' => $this->files->optionalUpload($item->thumbnail),
                ...$this->caption($item->caption),
                'disableContentTypeDetection' => Flag::orNull($item->disableContentTypeDetection),
            ]),
        };
    }

    private function replyParameters(Outgoing\ReplyTo $replyTo): W\ReplyParameters
    {
        $quote = $replyTo->quote === null ? null : $this->texts->text($replyTo->quote);
        $target = $replyTo->message;

        return new W\ReplyParameters(
            messageId: $target instanceof ChatMessage ? $target->messageId->value : $target->value,
            chatId: $target instanceof ChatMessage ? $this->users->chat($target->chat) : null,
            allowSendingWithoutReply: Flag::orNull($replyTo->allowWithoutReply),
            quote: $quote['text'] ?? null,
            quoteParseMode: $quote['parseMode'] ?? null,
            quoteEntities: $quote['entities'] ?? null,
            quotePosition: $replyTo->quotePosition,
        );
    }

    /**
     * @return array{foursquareId: ?string, foursquareType: ?string, googlePlaceId: ?string, googlePlaceType: ?string}
     */
    private function places(Outgoing\VenueMessage $venue): array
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
