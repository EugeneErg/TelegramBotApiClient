<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineAnswer;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\PreparedInlineMessage;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Result\InlineResult;
use EugeneErg\TelegramBotApiClient\Domain\Inline\WebAppQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Message\GuestQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;

/**
 * @internal
 */
interface InlineGateway
{
    /**
     * @throws TelegramExceptionInterface
     */
    public function answerInlineQuery(InlineQueryId $query, InlineAnswer $answer): void;

    /**
     * @throws TelegramExceptionInterface
     */
    public function answerWebAppQuery(WebAppQueryId $query, InlineResult $result): ?InlineMessageId;

    /**
     * @throws TelegramExceptionInterface
     */
    public function answerGuestQuery(GuestQueryId $query, InlineResult $result): InlineMessageId;

    /**
     * @throws TelegramExceptionInterface
     */
    public function savePreparedInlineMessage(
        UserId $user,
        InlineResult $result,
        bool $allowUsers,
        bool $allowBots,
        bool $allowGroups,
        bool $allowChannels,
    ): PreparedInlineMessage;
}
