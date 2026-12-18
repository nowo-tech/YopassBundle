<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Unit\Security;

use Nowo\YopassBundle\Security\ConfigurableYopassAccessChecker;
use Nowo\YopassBundle\Security\UserRef;
use Nowo\YopassBundle\Tests\Stub\TestUser;
use Nowo\YopassBundle\Tests\Support\Ddd\SecurityUserDto;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;

use function in_array;

final class ConfigurableYopassAccessCheckerTest extends TestCase
{
    public function testAdminBypassesFeatureChecks(): void
    {
        $security = $this->createMock(Security::class);
        $security->method('isGranted')->willReturnCallback(
            static fn (string $role): bool => $role === 'ROLE_ADMIN',
        );

        $checker = new ConfigurableYopassAccessChecker(
            $security,
            ['ROLE_ADMIN'],
            ['ROLE_USER'],
            ['ROLE_USER'],
            ['ROLE_USER'],
            ['ROLE_USER'],
        );

        self::assertTrue($checker->canAccess());
        self::assertTrue($checker->canCreate());
        self::assertTrue($checker->canList());
        self::assertTrue($checker->canRevoke());
    }

    public function testUserRoleGrantsCreateWhenConfigured(): void
    {
        $security = $this->createMock(Security::class);
        $security->method('isGranted')->willReturnCallback(
            static fn (string $role): bool => $role === 'ROLE_USER',
        );

        $checker = new ConfigurableYopassAccessChecker(
            $security,
            ['ROLE_ADMIN'],
            ['ROLE_USER'],
            ['ROLE_USER'],
            ['ROLE_USER'],
            ['ROLE_SPECIAL'],
        );

        self::assertTrue($checker->canCreate());
        self::assertFalse($checker->canRevoke());
    }

    public function testAccessAndListRespectConfiguredRoles(): void
    {
        $security = $this->createMock(Security::class);
        $security->method('isGranted')->willReturnCallback(
            static fn (string $role): bool => $role === 'ROLE_LIST_ONLY',
        );

        $checker = new ConfigurableYopassAccessChecker(
            $security,
            ['ROLE_ADMIN'],
            ['ROLE_ACCESS'],
            ['ROLE_CREATE'],
            ['ROLE_LIST_ONLY'],
            ['ROLE_REVOKE'],
        );

        self::assertFalse($checker->canAccess());
        self::assertFalse($checker->canCreate());
        self::assertTrue($checker->canList());
        self::assertFalse($checker->canRevoke());
    }

    public function testNoRolesDeniesEverythingForNonAdmin(): void
    {
        $security = $this->createMock(Security::class);
        $security->method('isGranted')->willReturn(false);

        $checker = new ConfigurableYopassAccessChecker(
            $security,
            ['ROLE_ADMIN'],
            ['ROLE_USER'],
            ['ROLE_USER'],
            ['ROLE_USER'],
            ['ROLE_USER'],
        );

        self::assertFalse($checker->canAccess());
        self::assertFalse($checker->canCreate());
        self::assertFalse($checker->canList());
        self::assertFalse($checker->canRevoke());
    }

    /**
     * 2.5.0 (ZMT-M1): a token left over from another person's request (kept-alive worker, `security: false`) never
     * lends its roles to the reference the checker is given, in either direction.
     */
    public function testAStaleTokenOfAnotherPersonNeverDecidesForTheReference(): void
    {
        $granting = $this->checkerWithToken(new TestUser('stale', 'stale@example.com', ['ROLE_YOPASS', 'ROLE_YOPASS_CREATE']), ['ROLE_YOPASS', 'ROLE_YOPASS_CREATE']);
        $carol    = new UserRef('carol', 'carol@example.com', ['ROLE_YOPASS']);
        self::assertTrue($granting->canAccess($carol));
        self::assertFalse($granting->canCreate($carol), 'The stale token holds ROLE_YOPASS_CREATE; carol does not.');

        $denying = $this->checkerWithToken(new TestUser('stale', 'stale@example.com', ['ROLE_USER']), ['ROLE_USER']);
        $ann     = new UserRef('ann', 'ann@example.com', ['ROLE_YOPASS', 'ROLE_YOPASS_CREATE']);
        self::assertTrue($denying->canAccess($ann), 'The stale token holds only ROLE_USER; ann is fully granted.');
        self::assertTrue($denying->canCreate($ann));
    }

    /**
     * 2.5.0 (ZMT-M1): the token decides (role hierarchy included) only for its own user: same id, read the same way.
     */
    public function testTheTokenDecidesOnlyForItsOwnUser(): void
    {
        $checker = $this->checkerWithToken(new TestUser('ann', 'ann@example.com', ['ROLE_USER']), ['ROLE_USER', 'ROLE_YOPASS_CREATE']);

        self::assertTrue($checker->canCreate(new UserRef('ann', 'ann@example.com', [])), 'Same user: the token (hierarchy) decides.');
        self::assertFalse($checker->canCreate(new UserRef('ann', 'ann', [], true)), 'An identifier standing in for the id is another reading.');
        self::assertFalse($checker->canCreate(new UserRef('bob', 'bob@example.com', [])));
    }

    /**
     * 2.5.1 (ZMT-v-L1): a stale token of another user class that shares the id (Admin#5 against principal 5) never
     * decides: the identifiers differ, or the reference has none, so the reference's own roles decide.
     */
    public function testATokenOfAnotherUserClassWithTheSameIdNeverDecides(): void
    {
        $security = $this->createMock(Security::class);
        $security->method('getUser')->willReturn(new SecurityUserDto('5', 'admin@example.com', ['ROLE_YOPASS_CREATE']));
        $security->method('isGranted')->willReturn(true);
        $checker = new ConfigurableYopassAccessChecker($security, [], ['ROLE_YOPASS'], ['ROLE_YOPASS_CREATE'], ['ROLE_YOPASS'], ['ROLE_YOPASS_REVOKE']);

        self::assertFalse($checker->canCreate(new UserRef('5', 'member@example.com', ['ROLE_YOPASS'])), 'Same id, another identifier.');
        self::assertFalse($checker->canCreate(new UserRef('5', '', ['ROLE_YOPASS'])), 'No identifier on the reference: its roles decide.');
        self::assertTrue($checker->canCreate(new UserRef('5', 'admin@example.com', [])), 'The token\'s own user still uses the token.');
    }

    /**
     * @param list<string> $granted the roles the token's `isGranted()` grants
     */
    private function checkerWithToken(TestUser $tokenUser, array $granted): ConfigurableYopassAccessChecker
    {
        $security = $this->createMock(Security::class);
        $security->method('getUser')->willReturn($tokenUser);
        $security->method('isGranted')->willReturnCallback(static fn (string $role): bool => in_array($role, $granted, true));

        return new ConfigurableYopassAccessChecker($security, [], ['ROLE_YOPASS'], ['ROLE_YOPASS_CREATE'], ['ROLE_YOPASS'], ['ROLE_YOPASS_REVOKE']);
    }
}
