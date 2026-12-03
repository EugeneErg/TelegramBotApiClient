<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Widget;

/**
 * The query carries data for the bot.
 */
final readonly class DataQuery implements WidgetQueryKind
{
    /**
     * @param ?TonWallet $walletCard the user's wallet card, if they attached it
     */
    public function __construct(public ?TonWallet $walletCard = null) {}
}
