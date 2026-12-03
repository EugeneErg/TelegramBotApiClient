<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;

use EugeneErg\TelegramBotApiClient\Domain\Inline\ChosenInlineResult;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineChatType;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineQuery;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineResultId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\PreparedInlineMessage;
use EugeneErg\TelegramBotApiClient\Domain\Inline\PreparedInlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use InvalidArgumentException;

/**
 * @internal
 */
final readonly class InlineMapper
{
    public function __construct(private UserMapper $users) {}

    public function query(W\InlineQuery $query): InlineQuery
    {
        return new InlineQuery(
            new InlineQueryId($query->id),
            $this->users->user($query->from),
            $query->query,
            $query->offset,
            // An unknown chat type is as good as an undetermined one.
            $query->chatType === null ? null : InlineChatType::tryFrom($query->chatType),
            $query->location === null ? null : self::point($query->location),
        );
    }

    public function chosenResult(W\ChosenInlineResult $result): ChosenInlineResult
    {
        try {
            $id = new InlineResultId($result->resultId);
        } catch (InvalidArgumentException $exception) {
            throw MappingException::because('Invalid inline result id.', $exception);
        }

        return new ChosenInlineResult(
            $id,
            $this->users->user($result->from),
            $result->query,
            $result->location === null ? null : self::point($result->location),
            $result->inlineMessageId === null ? null : new InlineMessageId($result->inlineMessageId),
        );
    }

    public function prepared(W\PreparedInlineMessage $message): PreparedInlineMessage
    {
        return new PreparedInlineMessage(new PreparedInlineMessageId($message->id), UserMapper::date($message->expirationDate));
    }

    private static function point(W\Location $location): GeoPoint
    {
        return new GeoPoint($location->latitude, $location->longitude);
    }
}
