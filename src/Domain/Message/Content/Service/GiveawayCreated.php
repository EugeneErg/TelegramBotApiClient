<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

final readonly class GiveawayCreated implements ServiceEvent
{
    /**
     * @param ?int $prizeStars for giveaways of Telegram Stars
     */
    public function __construct(public ?int $prizeStars = null) {}
}
