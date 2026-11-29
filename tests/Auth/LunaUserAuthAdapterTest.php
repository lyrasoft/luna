<?php

declare(strict_types=1);

namespace Lyrasoft\Luna\Tests\Auth;

use Lyrasoft\Luna\Auth\LunaUserAuthAdapter;
use Lyrasoft\Luna\Entity\User;
use Lyrasoft\Luna\User\UserService;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class LunaUserAuthAdapterTest extends TestCase
{
    #[Test]
    public function isLoginProxiesToUserService(): void
    {
        $service = $this->createMock(UserService::class);
        $service->expects($this->once())->method('isLogin')->willReturn(true);

        $this->assertTrue(new LunaUserAuthAdapter($service)->isLogin());
    }

    #[Test]
    public function loadProxiesToUserService(): void
    {
        $user = new User();
        $service = $this->createMock(UserService::class);
        $service->expects($this->once())->method('load')->with(['id' => 5])->willReturn($user);

        $this->assertSame($user, new LunaUserAuthAdapter($service)->load(['id' => 5]));
    }

    #[Test]
    public function isExistsDependsOnLoadResult(): void
    {
        $service = $this->createStub(UserService::class);
        $service->method('load')->willReturnOnConsecutiveCalls(new User(), null);

        $adapter = new LunaUserAuthAdapter($service);

        $this->assertTrue($adapter->isExists(1));
        $this->assertFalse($adapter->isExists(2));
    }

    #[Test]
    public function getCurrentReturnsCurrentUser(): void
    {
        $user = new User();
        $service = $this->createMock(UserService::class);
        $service->expects($this->once())->method('getCurrentUser')->willReturn($user);

        $this->assertSame($user, new LunaUserAuthAdapter($service)->getCurrent());
    }

    #[Test]
    public function canProxiesToUserService(): void
    {
        $user = new User();
        $service = $this->createMock(UserService::class);
        $service->expects($this->once())
            ->method('can')
            ->with('foo.edit', $user, 'a')
            ->willReturn(true);

        $this->assertTrue(new LunaUserAuthAdapter($service)->can('foo.edit', $user, 'a'));
    }
}
