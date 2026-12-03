<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use EugeneErg\TelegramBotApiClient\Application\Port\InlineGateway;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineAnswer;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\PreparedInlineMessage;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Result\InlineResult;
use EugeneErg\TelegramBotApiClient\Domain\Inline\WebAppQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Message\GuestQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\Flag;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;

/**
 * @internal
 */
final readonly class InlineAdapter implements InlineGateway
{
    public function __construct(
        private RawClientInterface $client,
        private Outbound\InlineMapper $outbound,
        private Inbound\InlineMapper $inbound,
    ) {}

    public function answerInlineQuery(InlineQueryId $query, InlineAnswer $answer): void
    {
        $this->client->call($this->outbound->answer($query, $answer));
    }

    public function answerWebAppQuery(WebAppQueryId $query, InlineResult $result): ?InlineMessageId
    {
        $sent = $this->client->call(new M\AnswerWebAppQuery($query->value, $this->outbound->result($result)));

        return $sent->inlineMessageId === null ? null : new InlineMessageId($sent->inlineMessageId);
    }

    public function answerGuestQuery(GuestQueryId $query, InlineResult $result): InlineMessageId
    {
        return new InlineMessageId($this->client->call(new M\AnswerGuestQuery($query->value, $this->outbound->result($result)))->inlineMessageId);
    }

    public function savePreparedInlineMessage(
        UserId $user,
        InlineResult $result,
        bool $allowUsers,
        bool $allowBots,
        bool $allowGroups,
        bool $allowChannels,
    ): PreparedInlineMessage {
        return $this->inbound->prepared($this->client->call(new M\SavePreparedInlineMessage(
            userId: $user->value,
            result: $this->outbound->result($result),
            allowUserChats: Flag::orNull($allowUsers),
            allowBotChats: Flag::orNull($allowBots),
            allowGroupChats: Flag::orNull($allowGroups),
            allowChannelChats: Flag::orNull($allowChannels),
        )));
    }
}
