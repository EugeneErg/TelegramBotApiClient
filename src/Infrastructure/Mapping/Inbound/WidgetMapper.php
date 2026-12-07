<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;

use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Widget;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;

/**
 * @internal
 */
final readonly class WidgetMapper
{
    public function __construct(private UserMapper $users, private Normalizer $normalizer) {}

    public function query(W\WidgetQuery $query): Widget\WidgetQuery
    {
        return new Widget\WidgetQuery(
            new Widget\WidgetQueryId($query->id),
            $this->users->user($query->from),
            $this->kind($query->type),
            $query->data,
            match (true) {
                $query->chat !== null && $query->messageId !== null => new ChatMessage($this->users->chat($query->chat)->id, new MessageId($query->messageId)),
                $query->inlineMessageId !== null => new InlineMessageId($query->inlineMessageId),
                default => null,
            },
            $query->chatInstance,
            $query->chatType,
            $query->widgetId === null ? null : new Widget\WidgetId($query->widgetId),
        );
    }

    public function sharedQuery(W\SharedWidgetQuery $query): Widget\WidgetQuery
    {
        return new Widget\WidgetQuery(
            new Widget\WidgetQueryId($query->id),
            $this->users->user($query->from),
            $this->kind($query->type),
            $query->data,
            widget: new Widget\WidgetId($query->widgetId),
        );
    }

    private function kind(W\WidgetQueryType $type): Widget\WidgetQueryKind
    {
        return match (true) {
            $type instanceof W\WidgetQueryTypeData => new Widget\DataQuery($type->walletCard === null ? null : new Widget\TonWallet($type->walletCard->address, self::balance($type->walletCard->amount))),
            $type instanceof W\WidgetQueryTypeSignData => new Widget\SignedDataQuery($this->wallet($type->wallet), $type->signData),
            $type instanceof W\WidgetQueryTypeSentTransaction => new Widget\SentTransactionQuery($this->wallet($type->wallet), $type->msgHash),
            default => $this->unsupported($type),
        };
    }

    private function wallet(W\WidgetQueryWallet $wallet): Widget\TonWallet
    {
        return new Widget\TonWallet($wallet->address, self::balance($wallet->amount), $wallet->publicKey, $wallet->stateInit);
    }

    /**
     * @return numeric-string
     */
    private static function balance(string $amount): string
    {
        return is_numeric($amount) ? $amount : '0';
    }

    private function unsupported(W\WidgetQueryType $type): Widget\UnsupportedWidgetQueryKind
    {
        $data = $this->normalizer->normalize($type, null);
        $fields = [];

        foreach (is_array($data) ? $data : [] as $key => $value) {
            // @infection-ignore-all PHP keeps numeric keys as integers whatever the cast; the cast is for the type system
            $fields[(string) $key] = $value;
        }

        return new Widget\UnsupportedWidgetQueryKind(is_string($fields['type'] ?? null) ? $fields['type'] : 'unknown', $fields);
    }
}
