<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;

use EugeneErg\TelegramBotApiClient\Domain\Story;
use EugeneErg\TelegramBotApiClient\Domain\Story\Area;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use LogicException;

/**
 * @internal
 */
final readonly class StoryMapper
{
    public function __construct(
        private FileMapper $files,
        private TextMapper $texts,
        private ReactionMapper $reactions,
    ) {}

    public function media(Story\StoryMedia $media): W\InputStoryContent
    {
        return match (true) {
            $media instanceof Story\StoryPhoto => new W\InputStoryContentPhoto($this->files->upload($media->photo)),
            $media instanceof Story\StoryVideo => new W\InputStoryContentVideo(
                $this->files->upload($media->video),
                $media->duration,
                $media->coverAt,
                Flag::orNull($media->animation),
            ),
            default => throw new LogicException(sprintf('Unsupported story media %s.', $media::class)),
        };
    }

    /**
     * @return array{caption?: string, parseMode?: ?string, captionEntities?: ?list<W\MessageEntity>, areas?: list<W\StoryArea>}
     */
    public function details(Story\NewStory $story): array
    {
        $details = [];

        if ($story->caption !== null) {
            $text = $this->texts->text($story->caption);
            $details = ['caption' => $text['text'], 'parseMode' => $text['parseMode'], 'captionEntities' => $text['entities']];
        }

        if ($story->areas !== []) {
            $details['areas'] = array_map($this->area(...), $story->areas);
        }

        return $details;
    }

    private function area(Area\StoryArea $area): W\StoryArea
    {
        $position = $area->position;
        $kind = $area->kind;

        return new W\StoryArea(
            new W\AreaPosition($position->x, $position->y, $position->width, $position->height, $position->rotation, $position->cornerRadius),
            match (true) {
                $kind instanceof Area\LocationArea => new W\StoryAreaTypeLocation(
                    $kind->point->latitude,
                    $kind->point->longitude,
                    $kind->countryCode === null ? null : new W\LocationAddress($kind->countryCode, $kind->state, $kind->city, $kind->street),
                ),
                $kind instanceof Area\ReactionArea => new W\StoryAreaTypeSuggestedReaction($this->reactions->reaction($kind->reaction), Flag::orNull($kind->dark), Flag::orNull($kind->flipped)),
                $kind instanceof Area\LinkArea => new W\StoryAreaTypeLink($kind->url->value),
                $kind instanceof Area\WeatherArea => new W\StoryAreaTypeWeather($kind->temperature, $kind->emoji, $kind->backgroundColor),
                $kind instanceof Area\UniqueGiftArea => new W\StoryAreaTypeUniqueGift($kind->giftName),
                default => throw new LogicException(sprintf('Unsupported story area %s.', $kind::class)),
            },
        );
    }
}
