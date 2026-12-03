<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Entities\Business;
use App\Entities\User;
use App\Enums\PortalType;
use App\Enums\RoleType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * The dashboard's Users card: GET /api/{portal}/users?limit=5. The first few
 * users alphabetically, from exactly the users the manager may see on the
 * Users page; only for those who may manage users.
 */
final class UsersCardTest extends DoctrineTestCase
{
    private Business $sunny;

    private Business $warm;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sunny = $this->createBusiness('Sunny Panels', 'Solar');
        $this->warm = $this->createBusiness('Warm Homes', 'Boiler');

        // Created out of order, so the order below comes from sorting.
        foreach (['gina', 'bob', 'erin', 'alice', 'fred', 'carl', 'dana'] as $name) {
            $this->createUser("{$name}@sunny.example", PortalType::Installer, RoleType::Staff, business: $this->sunny);
        }

        $this->createUser('aaron@warm.example', PortalType::Installer, RoleType::Staff, business: $this->warm);
        $this->createUser('aaa-super@icaal.example', PortalType::Management, RoleType::SuperAdmin);
    }

    #[Test]
    public function theFirstFiveAlphabeticallyAreReturned(): void
    {
        $this->actAs($this->createUser('zed-admin@sunny.example', PortalType::Installer, RoleType::Admin, business: $this->sunny));

        $this->getJson('/api/installer/users?limit=5')
            ->assertOk()
            ->assertJsonPath('data.*.email', [
                'alice@sunny.example',
                'bob@sunny.example',
                'carl@sunny.example',
                'dana@sunny.example',
                'erin@sunny.example',
            ]);
    }

    #[Test]
    public function theCardLeavesOutYourOwnAccount(): void
    {
        // "alice" sorts first, so without ?others she'd be on her own card.
        $alice = $this->createUser('aa-alice@sunny.example', PortalType::Installer, RoleType::Admin, business: $this->sunny);
        $this->actAs($alice);

        $this->getJson('/api/installer/users?limit=5&others=1')
            ->assertOk()
            ->assertJsonPath('data.*.email', [
                'alice@sunny.example',
                'bob@sunny.example',
                'carl@sunny.example',
                'dana@sunny.example',
                'erin@sunny.example',
            ]);

        // The Users page itself still lists them (their row just can't be edited).
        self::assertContains('aa-alice@sunny.example', $this->getJson('/api/installer/users')->json('data.*.email'));
        $this->getJson('/api/installer/users?others=0&limit=1')->assertJsonPath('data.0.email', 'aa-alice@sunny.example');
        $this->getJson('/api/installer/users?others=maybe')->assertUnprocessable();
    }

    #[Test]
    public function managementCardsLeaveOutTheManagerToo(): void
    {
        $this->createUser('aab-staff@icaal.example', PortalType::Management, RoleType::Staff);
        $this->actAs($this->createUser('aaa-manager@icaal.example', PortalType::Management, RoleType::Admin));

        $this->getJson('/api/management/users?limit=2&others=1')
            ->assertJsonPath('data.*.email', ['aab-staff@icaal.example']);
    }

    #[Test]
    public function superAdminCardsLeaveOutThemselvesToo(): void
    {
        $this->actAs($this->createUser('aaa-boss@icaal.example', PortalType::Management, RoleType::SuperAdmin));

        $this->getJson('/api/management/users?limit=2&others=1')
            ->assertJsonPath('data.*.email', ['aaron@warm.example', 'alice@sunny.example']);
    }

    #[Test]
    public function theLimitNeverWidensTheScope(): void
    {
        // An Installer Admin: only their own business, never another's or a Super Admin.
        $this->actAs($this->createUser('zed-admin@sunny.example', PortalType::Installer, RoleType::Admin, business: $this->sunny));

        $emails = $this->getJson('/api/installer/users?limit=50')->json('data.*.email');

        self::assertNotContains('aaron@warm.example', $emails);
        self::assertNotContains('aaa-super@icaal.example', $emails);
        self::assertCount(8, $emails);
        self::assertSame($emails, $this->getJson('/api/installer/users')->json('data.*.email'));
    }

    #[Test]
    public function managementAdminsOnlySeeManagementUsers(): void
    {
        $this->createUser('kim-staff@icaal.example', PortalType::Management, RoleType::Staff);
        $this->createUser('lee-admin@icaal.example', PortalType::Management, RoleType::Admin);
        $this->actAs($this->createUser('zz-manager@icaal.example', PortalType::Management, RoleType::Admin));

        $this->getJson('/api/management/users?limit=10&others=1')
            ->assertOk()
            ->assertJsonPath('data.*.email', ['kim-staff@icaal.example', 'lee-admin@icaal.example']);
    }

    #[Test]
    public function managementSuperAdminsSeeEveryoneButSuperAdmins(): void
    {
        $this->actAs($this->createUser('zz-boss@icaal.example', PortalType::Management, RoleType::SuperAdmin));

        $this->getJson('/api/management/users?limit=3')
            ->assertOk()
            ->assertJsonPath('data.*.email', ['aaron@warm.example', 'alice@sunny.example', 'bob@sunny.example']);
    }

    #[Test]
    public function aBadOrHugeLimitIsHarmless(): void
    {
        $this->actAs($this->createUser('zz-manager@icaal.example', PortalType::Management, RoleType::Admin));

        $all = count($this->getJson('/api/management/users')->json('data'));

        self::assertCount($all, $this->getJson('/api/management/users?limit=abc')->json('data'));
        self::assertCount($all, $this->getJson('/api/management/users?limit=-1')->json('data'));
        self::assertCount($all, $this->getJson('/api/management/users?limit=100000')->json('data'));
    }

    /**
     * @return array<string, array{PortalType, RoleType, bool}>
     */
    public static function rolesWithoutManageUsers(): array
    {
        return [
            'management staff' => [PortalType::Management, RoleType::Staff, false],
            'installer staff' => [PortalType::Installer, RoleType::Staff, true],
            'installer admin without a business' => [PortalType::Installer, RoleType::Admin, false],
        ];
    }

    #[Test]
    #[DataProvider('rolesWithoutManageUsers')]
    public function rolesThatCantManageUsersGetNoCard(PortalType $portal, RoleType $role, bool $withBusiness): void
    {
        $this->actAs($this->createUser('someone@example.com', $portal, $role, business: $withBusiness ? $this->sunny : null));

        $this->getJson("/api/{$portal->slug()}/users?limit=5")->assertForbidden();
        // The session tells the dashboard to leave the card out.
        self::assertNotContains('manage-users', $this->getJson('/api/auth/session')->json('data.portals.0.abilities'));
    }

    #[Test]
    public function guestsGetNothing(): void
    {
        $this->getJson('/api/management/users?limit=5')->assertUnauthorized();
    }

    private function actAs(User $user): void
    {
        $this->actingAs(new AuthenticatedUser($user));
    }
}
