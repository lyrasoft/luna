<?php

declare(strict_types=1);

namespace Lyrasoft\Luna\Auth;

use Lyrasoft\Luna\User\UserEntityInterface;
use Lyrasoft\Luna\User\UserService;
use Windwalker\Core\Auth\UserAuthAdapterInterface;

class LunaUserAuthAdapter implements UserAuthAdapterInterface
{
    public function __construct(protected UserService $userService) {}

    #[\Override]
    public function isLogin(): bool
    {
        return $this->userService->isLogin();
    }

    #[\Override]
    public function load(mixed $conditions = null): ?object
    {
        return $this->userService->load($conditions);
    }

    #[\Override]
    public function getCurrent(): ?UserEntityInterface
    {
        if (!$this->isLogin()) {
            return null;
        }

        return $this->userService->getCurrentUser();
    }

    #[\Override]
    public function isExists(mixed $conditions): bool
    {
        return $this->load($conditions) !== null;
    }

    #[\Override]
    public function can(\UnitEnum|string $policy, mixed $user = null, ...$args): bool
    {
        return $this->userService->can($policy, $user, ...$args);
    }

    #[\Override]
    public function setCurrent(?object $user): static
    {
        $this->userService->setCurrentUser($user);

        return $this;
    }
}
