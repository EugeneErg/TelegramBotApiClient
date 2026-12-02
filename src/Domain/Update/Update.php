<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

final readonly class Update
{
    public function __construct(
        public UpdateId $id,
        public UpdateEvent $event,
    ) {}
}
