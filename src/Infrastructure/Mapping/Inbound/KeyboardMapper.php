<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;

use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackData;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ButtonStyle;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use InvalidArgumentException;

/**
 * Inline keyboards attached to received messages.
 *
 * @internal
 */
final readonly class KeyboardMapper
{
    public function __construct(private Normalizer $normalizer) {}

    public function inlineKeyboard(W\InlineKeyboardMarkup $markup): Inline\InlineKeyboard
    {
        return new Inline\InlineKeyboard(...array_map(
            fn(array $row): array => array_map($this->button(...), $row),
            $markup->inlineKeyboard,
        ));
    }

    public function button(W\InlineKeyboardButton $button): Inline\InlineButton
    {
        try {
            return $this->known($button) ?? $this->unsupported($button);
        } catch (InvalidArgumentException) {
            return $this->unsupported($button);
        }
    }

    private function known(W\InlineKeyboardButton $button): ?Inline\InlineButton
    {
        $icon = $button->iconCustomEmojiId === null ? null : new CustomEmojiId($button->iconCustomEmojiId);
        $style = $button->style === null ? null : ButtonStyle::tryFrom($button->style);
        $disabled = $button->disabled !== null;

        if ($button->style !== null && $style === null) {
            return null;
        }

        return match (true) {
            $button->url !== null => new Inline\UrlButton($button->text, new Url($button->url), $icon, $style, $disabled),
            $button->callbackData !== null => new Inline\CallbackButton($button->text, new CallbackData($button->callbackData), $icon, $style, $disabled),
            $button->webApp !== null => new Inline\WebAppButton($button->text, new Url($button->webApp->url), $icon, $style, $disabled),
            $button->loginUrl !== null => new Inline\LoginButton($button->text, new Inline\LoginUrl(
                new Url($button->loginUrl->url),
                $button->loginUrl->forwardText,
                $button->loginUrl->botUsername === null ? null : new ChatUsername($button->loginUrl->botUsername),
                $button->loginUrl->requestWriteAccess ?? false,
            ), $icon, $style, $disabled),
            $button->switchInlineQuery !== null => new Inline\SwitchInlineQueryButton($button->text, $button->switchInlineQuery, false, $icon, $style, $disabled),
            $button->switchInlineQueryCurrentChat !== null => new Inline\SwitchInlineQueryButton($button->text, $button->switchInlineQueryCurrentChat, true, $icon, $style, $disabled),
            $button->switchInlineQueryChosenChat !== null => new Inline\ChosenChatInlineQueryButton(
                $button->text,
                $button->switchInlineQueryChosenChat->query ?? '',
                $button->switchInlineQueryChosenChat->allowUserChats ?? false,
                $button->switchInlineQueryChosenChat->allowBotChats ?? false,
                $button->switchInlineQueryChosenChat->allowGroupChats ?? false,
                $button->switchInlineQueryChosenChat->allowChannelChats ?? false,
                $icon,
                $style,
                $disabled,
            ),
            $button->copyText !== null => new Inline\CopyTextButton($button->text, $button->copyText->text, $icon, $style, $disabled),
            $button->callbackGame !== null => new Inline\GameButton($button->text, $icon, $style, $disabled),
            $button->pay === true => new Inline\PayButton($button->text, $icon, $style, $disabled),
            default => null,
        };
    }

    private function unsupported(W\InlineKeyboardButton $button): Inline\UnsupportedButton
    {
        /** @var array<string, mixed> $data */
        $data = $this->normalizer->normalize($button, null);

        return new Inline\UnsupportedButton($button->text === '' ? '?' : $button->text, $data);
    }
}
