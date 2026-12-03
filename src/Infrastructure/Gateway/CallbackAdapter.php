<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use EugeneErg\TelegramBotApiClient\Application\Port\CallbackGateway;
use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\Flag;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\AnswerCallbackQuery;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;

/**
 * @internal
 */
final readonly class CallbackAdapter implements CallbackGateway
{
    public function __construct(private RawClientInterface $client) {}

    public function answer(CallbackQueryId $query, ?string $text, bool $alert, ?Url $url, ?Duration $cacheTime): void
    {
        $this->client->call(new AnswerCallbackQuery($query->value, $text, Flag::orNull($alert), $url?->value, $cacheTime?->seconds));
    }
}
