<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;

use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use InvalidArgumentException;

/**
 * Rejects send options a Bot API method does not have, instead of silently dropping them.
 *
 * @internal
 */
final class UnsupportedOptions
{
    public const REPLY_TO = 'reply to';
    public const PAID_BROADCAST = 'paid broadcast';
    public const BUSINESS_CONNECTION = 'business connection';
    public const EFFECT = 'message effect';
    public const THREAD = 'forum topic';
    public const EPHEMERAL = 'ephemeral';
    public const DIRECT_MESSAGES_TOPIC = 'direct messages topic';
    public const SUGGESTED_POST = 'suggested post';

    /**
     * @param self::* ...$unsupported
     */
    public static function reject(SendOptions $options, string $what, string ...$unsupported): void
    {
        foreach ($unsupported as $option) {
            $set = match ($option) {
                self::REPLY_TO => $options->replyTo !== null,
                self::PAID_BROADCAST => $options->allowPaidBroadcast,
                self::BUSINESS_CONNECTION => $options->businessConnectionId !== null,
                self::EFFECT => $options->effect !== null,
                self::THREAD => $options->threadId !== null,
                self::EPHEMERAL => $options->ephemeral !== null,
                self::DIRECT_MESSAGES_TOPIC => $options->directMessagesTopic !== null,
                self::SUGGESTED_POST => $options->suggestedPost !== null,
            };

            if ($set) {
                throw new InvalidArgumentException(sprintf('%s cannot have the "%s" option: Telegram does not support it there.', $what, $option));
            }
        }
    }
}
