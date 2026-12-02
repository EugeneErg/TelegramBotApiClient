<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Member;

/**
 * Permissions granted to members, e.g. ChatPermissions::of(ChatPermission::SendMessages, ChatPermission::SendPhotos);
 * ChatPermissions::none() makes the chat read-only.
 * Whatever is not in the set is not granted. Immutable.
 */
final readonly class ChatPermissions
{
    /** @var list<ChatPermission> */
    public array $granted;

    private function __construct(ChatPermission ...$granted)
    {
        $this->granted = array_values(array_filter(
            ChatPermission::cases(),
            static fn(ChatPermission $permission): bool => in_array($permission, $granted, true),
        ));
    }

    public static function of(ChatPermission ...$granted): self
    {
        return new self(...$granted);
    }

    public static function all(): self
    {
        return new self(...ChatPermission::cases());
    }

    public static function none(): self
    {
        return new self();
    }

    public function allows(ChatPermission $permission): bool
    {
        return in_array($permission, $this->granted, true);
    }

    public function with(ChatPermission ...$permissions): self
    {
        return new self(...$this->granted, ...$permissions);
    }

    public function without(ChatPermission ...$permissions): self
    {
        return new self(...array_filter($this->granted, static fn(ChatPermission $granted): bool => !in_array($granted, $permissions, true)));
    }
}
