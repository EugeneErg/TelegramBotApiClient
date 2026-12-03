<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;

use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ReplyMarkup;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Hydrator;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\NamedType;
use LogicException;

/**
 * @internal
 */
final readonly class KeyboardMapper
{
    public function __construct(
        private Hydrator $hydrator,
        private ChatMapper $chats,
    ) {}

    public function markup(ReplyMarkup $markup): W\InlineKeyboardMarkup|W\ReplyKeyboardMarkup|W\ReplyKeyboardRemove|W\ForceReply
    {
        return match (true) {
            $markup instanceof Inline\InlineKeyboard => $this->inlineKeyboard($markup),
            $markup instanceof Reply\ReplyKeyboard => new W\ReplyKeyboardMarkup(
                array_map(fn(array $row): array => array_map($this->keyboardButton(...), $row), $markup->rows),
                Flag::orNull($markup->persistent),
                Flag::orNull($markup->resize),
                Flag::orNull($markup->oneTime),
                $markup->placeholder?->value,
                Flag::orNull($markup->selective),
            ),
            $markup instanceof Reply\RemoveKeyboard => new W\ReplyKeyboardRemove(true, Flag::orNull($markup->selective)),
            $markup instanceof Reply\ForceReply => new W\ForceReply(true, $markup->placeholder?->value, Flag::orNull($markup->selective)),
            default => throw new LogicException(sprintf('Unsupported reply markup %s.', $markup::class)),
        };
    }

    public function inlineKeyboard(Inline\InlineKeyboard $keyboard): W\InlineKeyboardMarkup
    {
        return new W\InlineKeyboardMarkup(array_map(
            fn(array $row): array => array_map($this->inlineButton(...), $row),
            $keyboard->rows,
        ));
    }

    public function inlineButton(Inline\InlineButton $button): W\InlineKeyboardButton
    {
        if ($button instanceof Inline\UnsupportedButton) {
            $raw = $this->hydrator->hydrate($button->data, new NamedType('InlineKeyboardButton'));

            return $raw instanceof W\InlineKeyboardButton ? $raw : throw new LogicException('Invalid raw button.');
        }

        $common = [
            'text' => $button->text,
            'iconCustomEmojiId' => $button->icon?->value,
            'style' => $button->style?->value,
            'disabled' => $button->disabled ? new W\DisabledButton() : null,
        ];

        return new W\InlineKeyboardButton(...[...$common, ...match (true) {
            $button instanceof Inline\UrlButton => ['url' => $button->url->value],
            $button instanceof Inline\CallbackButton => ['callbackData' => $button->data->value],
            $button instanceof Inline\WebAppButton => ['webApp' => new W\WebAppInfo($button->url->value)],
            $button instanceof Inline\LoginButton => ['loginUrl' => new W\LoginUrl(
                $button->loginUrl->url->value,
                $button->loginUrl->forwardText,
                $button->loginUrl->botUsername?->value,
                Flag::orNull($button->loginUrl->requestWriteAccess),
            )],
            $button instanceof Inline\SwitchInlineQueryButton => $button->currentChat
                ? ['switchInlineQueryCurrentChat' => $button->query]
                : ['switchInlineQuery' => $button->query],
            $button instanceof Inline\ChosenChatInlineQueryButton => ['switchInlineQueryChosenChat' => new W\SwitchInlineQueryChosenChat(
                $button->query,
                Flag::orNull($button->allowUsers),
                Flag::orNull($button->allowBots),
                Flag::orNull($button->allowGroups),
                Flag::orNull($button->allowChannels),
            )],
            $button instanceof Inline\CopyTextButton => ['copyText' => new W\CopyTextButton($button->textToCopy)],
            $button instanceof Inline\GameButton => ['callbackGame' => new W\CallbackGame()],
            $button instanceof Inline\PayButton => ['pay' => true],
            default => throw new LogicException(sprintf('Unsupported inline button %s.', $button::class)),
        }]);
    }

    public function keyboardButton(Reply\KeyboardButton $button): W\KeyboardButton
    {
        $common = [
            'text' => $button->text,
            'iconCustomEmojiId' => $button->icon?->value,
            'style' => $button->style?->value,
        ];

        return new W\KeyboardButton(...[...$common, ...match (true) {
            $button instanceof Reply\TextButton => [],
            $button instanceof Reply\RequestContactButton => ['requestContact' => true],
            $button instanceof Reply\RequestLocationButton => ['requestLocation' => true],
            $button instanceof Reply\RequestPollButton => ['requestPoll' => new W\KeyboardButtonPollType($button->kind?->value)],
            $button instanceof Reply\WebAppButton => ['webApp' => new W\WebAppInfo($button->url->value)],
            $button instanceof Reply\RequestUsersButton => ['requestUsers' => new W\KeyboardButtonRequestUsers(
                requestId: $button->requestId,
                userIsBot: $button->bots,
                userIsPremium: $button->premium,
                maxQuantity: $button->maxQuantity,
                requestName: Flag::orNull($button->requestName),
                requestUsername: Flag::orNull($button->requestUsername),
                requestPhoto: Flag::orNull($button->requestPhoto),
            )],
            $button instanceof Reply\RequestChatButton => ['requestChat' => new W\KeyboardButtonRequestChat(
                requestId: $button->requestId,
                chatIsChannel: $button->channel,
                chatIsForum: $button->forum,
                chatHasUsername: $button->hasUsername,
                chatIsCreated: $button->ownedByUser,
                userAdministratorRights: $button->userRights === null ? null : new W\ChatAdministratorRights(...$this->chats->rights($button->userRights)),
                botAdministratorRights: $button->botRights === null ? null : new W\ChatAdministratorRights(...$this->chats->rights($button->botRights)),
                botIsMember: Flag::orNull($button->botIsMember),
                requestTitle: Flag::orNull($button->requestTitle),
                requestUsername: Flag::orNull($button->requestUsername),
                requestPhoto: Flag::orNull($button->requestPhoto),
            )],
            $button instanceof Reply\RequestManagedBotButton => ['requestManagedBot' => new W\KeyboardButtonRequestManagedBot(
                $button->requestId,
                $button->suggestedName,
                $button->suggestedUsername,
            )],
            default => throw new LogicException(sprintf('Unsupported keyboard button %s.', $button::class)),
        }]);
    }
}
