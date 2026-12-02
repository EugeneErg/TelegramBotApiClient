<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Business;

/**
 * Rights the business account granted to the bot. Immutable.
 */
final readonly class BusinessRights
{
    /** @var list<BusinessRight> */
    public array $granted;

    public function __construct(BusinessRight ...$granted)
    {
        $this->granted = array_values(array_filter(
            BusinessRight::cases(),
            static fn(BusinessRight $right): bool => in_array($right, $granted, true),
        ));
    }

    public function allows(BusinessRight $right): bool
    {
        return in_array($right, $this->granted, true);
    }
}
