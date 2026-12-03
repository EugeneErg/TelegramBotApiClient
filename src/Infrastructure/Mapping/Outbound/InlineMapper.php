<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;

use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineAnswer;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineResultsButton;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Result;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Thumbnail;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\InlineMessageContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMessage;
use EugeneErg\TelegramBotApiClient\Domain\Widget\SharedWidgetMessage;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use InvalidArgumentException;
use LogicException;

/**
 * @internal
 */
final readonly class InlineMapper
{
    public function __construct(
        private SendMethodFactory $send,
        private TextMapper $texts,
        private KeyboardMapper $keyboards,
        private InvoiceMapper $invoices,
    ) {}

    public function answer(InlineQueryId $query, InlineAnswer $answer): M\AnswerInlineQuery
    {
        return new M\AnswerInlineQuery(
            inlineQueryId: $query->value,
            results: array_map($this->result(...), $answer->results),
            cacheTime: $answer->cacheTime?->seconds,
            isPersonal: Flag::orNull($answer->personal),
            nextOffset: $answer->nextOffset,
            button: $answer->button === null ? null : $this->button($answer->button),
        );
    }

    public function result(Result\InlineResult $result): W\InlineQueryResult
    {
        $id = $result->id->value;
        $keyboard = $result->keyboard === null ? null : $this->keyboards->inlineKeyboard($result->keyboard);

        return match (true) {
            $result instanceof Result\Article => new W\InlineQueryResultArticle(...[
                'id' => $id,
                'title' => $result->title,
                'inputMessageContent' => $this->content($result->content),
                'replyMarkup' => $keyboard,
                'url' => $result->url?->value,
                'description' => $result->description,
                ...self::thumbnail($result->thumbnail),
            ]),
            $result instanceof Result\Photo => $result->photo instanceof FileId
                ? new W\InlineQueryResultCachedPhoto(...[
                    'id' => $id,
                    'photoFileId' => $result->photo->value,
                    'title' => $result->title,
                    'description' => $result->description,
                    ...$this->send->caption($result->caption),
                    'showCaptionAboveMedia' => Flag::orNull($result->captionAboveMedia),
                    'replyMarkup' => $keyboard,
                    'inputMessageContent' => $this->optionalContent($result->content),
                ])
                : new W\InlineQueryResultPhoto(...[
                    'id' => $id,
                    'photoUrl' => $result->photo->value,
                    'thumbnailUrl' => self::required($result->thumbnail?->value),
                    'photoWidth' => $result->width,
                    'photoHeight' => $result->height,
                    'title' => $result->title,
                    'description' => $result->description,
                    ...$this->send->caption($result->caption),
                    'showCaptionAboveMedia' => Flag::orNull($result->captionAboveMedia),
                    'replyMarkup' => $keyboard,
                    'inputMessageContent' => $this->optionalContent($result->content),
                ]),
            $result instanceof Result\Gif => $result->animation instanceof FileId
                ? new W\InlineQueryResultCachedGif(...[
                    'id' => $id,
                    'gifFileId' => $result->animation->value,
                    'title' => $result->title,
                    ...$this->send->caption($result->caption),
                    'showCaptionAboveMedia' => Flag::orNull($result->captionAboveMedia),
                    'replyMarkup' => $keyboard,
                    'inputMessageContent' => $this->optionalContent($result->content),
                ])
                : new W\InlineQueryResultGif(...[
                    'id' => $id,
                    'gifUrl' => $result->animation->value,
                    'gifWidth' => $result->width,
                    'gifHeight' => $result->height,
                    'gifDuration' => $result->duration?->seconds,
                    'thumbnailUrl' => self::required($result->thumbnail?->value),
                    'thumbnailMimeType' => $result->thumbnailFormat?->value,
                    'title' => $result->title,
                    ...$this->send->caption($result->caption),
                    'showCaptionAboveMedia' => Flag::orNull($result->captionAboveMedia),
                    'replyMarkup' => $keyboard,
                    'inputMessageContent' => $this->optionalContent($result->content),
                ]),
            $result instanceof Result\Mpeg4Gif => $result->animation instanceof FileId
                ? new W\InlineQueryResultCachedMpeg4Gif(...[
                    'id' => $id,
                    'mpeg4FileId' => $result->animation->value,
                    'title' => $result->title,
                    ...$this->send->caption($result->caption),
                    'showCaptionAboveMedia' => Flag::orNull($result->captionAboveMedia),
                    'replyMarkup' => $keyboard,
                    'inputMessageContent' => $this->optionalContent($result->content),
                ])
                : new W\InlineQueryResultMpeg4Gif(...[
                    'id' => $id,
                    'mpeg4Url' => $result->animation->value,
                    'mpeg4Width' => $result->width,
                    'mpeg4Height' => $result->height,
                    'mpeg4Duration' => $result->duration?->seconds,
                    'thumbnailUrl' => self::required($result->thumbnail?->value),
                    'thumbnailMimeType' => $result->thumbnailFormat?->value,
                    'title' => $result->title,
                    ...$this->send->caption($result->caption),
                    'showCaptionAboveMedia' => Flag::orNull($result->captionAboveMedia),
                    'replyMarkup' => $keyboard,
                    'inputMessageContent' => $this->optionalContent($result->content),
                ]),
            $result instanceof Result\Video => $result->video instanceof FileId
                ? new W\InlineQueryResultCachedVideo(...[
                    'id' => $id,
                    'videoFileId' => $result->video->value,
                    'title' => $result->title,
                    'description' => $result->description,
                    ...$this->send->caption($result->caption),
                    'showCaptionAboveMedia' => Flag::orNull($result->captionAboveMedia),
                    'replyMarkup' => $keyboard,
                    'inputMessageContent' => $this->optionalContent($result->content),
                ])
                : new W\InlineQueryResultVideo(...[
                    'id' => $id,
                    'videoUrl' => $result->video->value,
                    'mimeType' => $result->embedded ? 'text/html' : 'video/mp4',
                    'thumbnailUrl' => self::required($result->thumbnail?->value),
                    'title' => $result->title,
                    ...$this->send->caption($result->caption),
                    'showCaptionAboveMedia' => Flag::orNull($result->captionAboveMedia),
                    'videoWidth' => $result->width,
                    'videoHeight' => $result->height,
                    'videoDuration' => $result->duration?->seconds,
                    'description' => $result->description,
                    'replyMarkup' => $keyboard,
                    'inputMessageContent' => $this->optionalContent($result->content),
                ]),
            $result instanceof Result\Audio => $result->audio instanceof FileId
                ? new W\InlineQueryResultCachedAudio(...[
                    'id' => $id,
                    'audioFileId' => $result->audio->value,
                    ...$this->send->caption($result->caption),
                    'replyMarkup' => $keyboard,
                    'inputMessageContent' => $this->optionalContent($result->content),
                ])
                : new W\InlineQueryResultAudio(...[
                    'id' => $id,
                    'audioUrl' => $result->audio->value,
                    'title' => self::required($result->title),
                    ...$this->send->caption($result->caption),
                    'performer' => $result->performer,
                    'audioDuration' => $result->duration?->seconds,
                    'replyMarkup' => $keyboard,
                    'inputMessageContent' => $this->optionalContent($result->content),
                ]),
            $result instanceof Result\Voice => $result->voice instanceof FileId
                ? new W\InlineQueryResultCachedVoice(...[
                    'id' => $id,
                    'voiceFileId' => $result->voice->value,
                    'title' => $result->title,
                    ...$this->send->caption($result->caption),
                    'replyMarkup' => $keyboard,
                    'inputMessageContent' => $this->optionalContent($result->content),
                ])
                : new W\InlineQueryResultVoice(...[
                    'id' => $id,
                    'voiceUrl' => $result->voice->value,
                    'title' => $result->title,
                    ...$this->send->caption($result->caption),
                    'voiceDuration' => $result->duration?->seconds,
                    'replyMarkup' => $keyboard,
                    'inputMessageContent' => $this->optionalContent($result->content),
                ]),
            $result instanceof Result\Document => $result->document instanceof FileId
                ? new W\InlineQueryResultCachedDocument(...[
                    'id' => $id,
                    'title' => $result->title,
                    'documentFileId' => $result->document->value,
                    'description' => $result->description,
                    ...$this->send->caption($result->caption),
                    'replyMarkup' => $keyboard,
                    'inputMessageContent' => $this->optionalContent($result->content),
                ])
                : new W\InlineQueryResultDocument(...[
                    'id' => $id,
                    'title' => $result->title,
                    ...$this->send->caption($result->caption),
                    'documentUrl' => $result->document->value,
                    'mimeType' => self::required($result->format)->value,
                    'description' => $result->description,
                    'replyMarkup' => $keyboard,
                    'inputMessageContent' => $this->optionalContent($result->content),
                    ...self::thumbnail($result->thumbnail),
                ]),
            $result instanceof Result\Sticker => new W\InlineQueryResultCachedSticker(
                id: $id,
                stickerFileId: $result->sticker->value,
                replyMarkup: $keyboard,
                inputMessageContent: $this->optionalContent($result->content),
            ),
            $result instanceof Result\Location => new W\InlineQueryResultLocation(...[
                'id' => $id,
                'latitude' => $result->location->point->latitude,
                'longitude' => $result->location->point->longitude,
                'title' => $result->title,
                'horizontalAccuracy' => $result->location->horizontalAccuracy,
                'livePeriod' => $result->location->livePeriod?->seconds,
                'heading' => $result->location->heading,
                'proximityAlertRadius' => $result->location->proximityAlertRadius,
                'replyMarkup' => $keyboard,
                'inputMessageContent' => $this->optionalContent($result->content),
                ...self::thumbnail($result->thumbnail),
            ]),
            $result instanceof Result\Venue => new W\InlineQueryResultVenue(...[
                'id' => $id,
                'latitude' => $result->venue->point->latitude,
                'longitude' => $result->venue->point->longitude,
                'title' => $result->venue->title,
                'address' => $result->venue->address,
                ...$this->send->places($result->venue),
                'replyMarkup' => $keyboard,
                'inputMessageContent' => $this->optionalContent($result->content),
                ...self::thumbnail($result->thumbnail),
            ]),
            $result instanceof Result\Contact => new W\InlineQueryResultContact(...[
                'id' => $id,
                'phoneNumber' => $result->contact->phoneNumber,
                'firstName' => $result->contact->firstName,
                'lastName' => $result->contact->lastName,
                'vcard' => $result->contact->vcard,
                'replyMarkup' => $keyboard,
                'inputMessageContent' => $this->optionalContent($result->content),
                ...self::thumbnail($result->thumbnail),
            ]),
            $result instanceof Result\Game => new W\InlineQueryResultGame(id: $id, gameShortName: $result->shortName, replyMarkup: $keyboard),
            default => throw new LogicException(sprintf('Unsupported inline result %s.', $result::class)),
        };
    }

    public function content(InlineMessageContent $content): W\InputMessageContent
    {
        return match (true) {
            $content instanceof Outgoing\TextMessage => new W\InputTextMessageContent(...[
                'messageText' => ($text = $this->texts->text($content->text))['text'],
                'parseMode' => $text['parseMode'],
                'entities' => $text['entities'],
                'linkPreviewOptions' => $content->linkPreview === null ? null : $this->send->linkPreview($content->linkPreview),
            ]),
            $content instanceof Outgoing\LocationMessage => new W\InputLocationMessageContent(
                latitude: $content->point->latitude,
                longitude: $content->point->longitude,
                horizontalAccuracy: $content->horizontalAccuracy,
                livePeriod: $content->livePeriod?->seconds,
                heading: $content->heading,
                proximityAlertRadius: $content->proximityAlertRadius,
            ),
            $content instanceof Outgoing\VenueMessage => new W\InputVenueMessageContent(...[
                'latitude' => $content->point->latitude,
                'longitude' => $content->point->longitude,
                'title' => $content->title,
                'address' => $content->address,
                ...$this->send->places($content),
            ]),
            $content instanceof Outgoing\ContactMessage => new W\InputContactMessageContent(
                phoneNumber: $content->phoneNumber,
                firstName: $content->firstName,
                lastName: $content->lastName,
                vcard: $content->vcard,
            ),
            $content instanceof Outgoing\InvoiceMessage => new W\InputInvoiceMessageContent(...$this->invoices->parameters($content->invoice)),
            $content instanceof RichMessage => $content->uploadsFiles()
                ? throw new InvalidArgumentException('An inline result cannot upload files or fetch URLs: use files already on Telegram (FileId).')
                : new W\InputRichMessageContent($this->send->richMessage($content)),
            $content instanceof WidgetMessage => new W\InputWidgetMessageContent(...$this->send->widget($content)),
            $content instanceof SharedWidgetMessage => new W\InputSharedWidgetMessageContent(...$this->send->sharedWidget($content)),
            default => throw new LogicException(sprintf('Unsupported inline message content %s.', $content::class)),
        };
    }

    private function optionalContent(?InlineMessageContent $content): ?W\InputMessageContent
    {
        return $content === null ? null : $this->content($content);
    }

    private function button(InlineResultsButton $button): W\InlineQueryResultsButton
    {
        return new W\InlineQueryResultsButton(
            text: $button->text,
            webApp: $button->webApp === null ? null : new W\WebAppInfo($button->webApp->value),
            startParameter: $button->startParameter?->value,
        );
    }

    /**
     * @return array{thumbnailUrl?: string, thumbnailWidth?: ?int, thumbnailHeight?: ?int}
     */
    private static function thumbnail(?Thumbnail $thumbnail): array
    {
        return $thumbnail === null ? [] : [
            'thumbnailUrl' => $thumbnail->url->value,
            'thumbnailWidth' => $thumbnail->width,
            'thumbnailHeight' => $thumbnail->height,
        ];
    }

    /**
     * Guaranteed by the factories of the result.
     *
     * @template T
     *
     * @param T|null $value
     *
     * @return T
     */
    private static function required(mixed $value): mixed
    {
        return $value ?? throw new LogicException('A result downloaded by URL lacks a required field.');
    }
}
