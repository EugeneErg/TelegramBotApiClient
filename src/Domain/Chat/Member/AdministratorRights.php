<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Member;

/**
 * Rights of an administrator, e.g. AdministratorRights::of(AdminRight::DeleteMessages, AdminRight::PinMessages);
 * promoting with AdministratorRights::none() demotes to a regular member.
 * Whatever is not in the set is not granted. Immutable.
 */
final readonly class AdministratorRights
{
    /** @var list<AdminRight> */
    public array $granted;

    /**
     * @param bool $anonymous the administrator's presence in the chat is hidden
     */
    private function __construct(public bool $anonymous, AdminRight ...$granted)
    {
        $this->granted = array_values(array_filter(
            AdminRight::cases(),
            static fn(AdminRight $right): bool => in_array($right, $granted, true),
        ));
    }

    public static function of(AdminRight ...$granted): self
    {
        return new self(false, ...$granted);
    }

    public static function all(): self
    {
        return new self(false, ...AdminRight::cases());
    }

    public static function none(): self
    {
        return new self(false);
    }

    public function allows(AdminRight $right): bool
    {
        return in_array($right, $this->granted, true);
    }

    public function with(AdminRight ...$rights): self
    {
        return new self($this->anonymous, ...$this->granted, ...$rights);
    }

    public function without(AdminRight ...$rights): self
    {
        return new self($this->anonymous, ...array_filter($this->granted, static fn(AdminRight $granted): bool => !in_array($granted, $rights, true)));
    }

    public function anonymously(bool $anonymous = true): self
    {
        return new self($anonymous, ...$this->granted);
    }

    /**
     * No rights and not anonymous: a regular member.
     */
    public function isEmpty(): bool
    {
        return $this->granted === [] && !$this->anonymous;
    }
}
