<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Double;

/**
 * The boolean parameters that are on unless turned off: every other flag left out means "no".
 */
final class TrueByDefault
{
    public const FLAGS = [
        'Application\\Bot::setGameScore $editMessage',
        'Domain\\Business\\AcceptedGifts::__construct $fromChannels',
        'Domain\\Business\\AcceptedGifts::__construct $limited',
        'Domain\\Business\\AcceptedGifts::__construct $premiumSubscription',
        'Domain\\Business\\AcceptedGifts::__construct $unique',
        'Domain\\Business\\AcceptedGifts::__construct $unlimited',
        'Domain\\Chat\\Member\\AdministratorRights::anonymously $anonymous',
        'Domain\\Gift\\GiftQuery::__construct $fromBlockchain',
        'Domain\\Gift\\GiftQuery::__construct $limitedNonUpgradable',
        'Domain\\Gift\\GiftQuery::__construct $limitedUpgradable',
        'Domain\\Gift\\GiftQuery::__construct $unique',
        'Domain\\Gift\\GiftQuery::__construct $unlimited',
        'Domain\\Keyboard\\Reply\\ReplyKeyboard::__construct $resize',
        'Domain\\Message\\Outgoing\\PollMessage::allowRevoting $allow',
        'Domain\\Message\\Rich\\RichMessage::blocks $detectEntities',
        'Domain\\Message\\Rich\\RichMessage::html $detectEntities',
        'Domain\\Message\\Rich\\RichMessage::markdown $detectEntities',
        'Domain\\Poll\\Poll::__construct $isAnonymous',
    ];
}
