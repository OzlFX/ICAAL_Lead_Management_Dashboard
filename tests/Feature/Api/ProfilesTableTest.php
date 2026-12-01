<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\ProfilesMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\Profile;
use App\Entities\User;
use App\Enums\PortalType;
use App\Enums\RoleType;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * The "profiles" table behind the user settings popup: one row per user
 * (sharing the user's id), mirroring their portal access, role and business.
 */
final class ProfilesTableTest extends DoctrineTestCase
{
    #[Test]
    public function aProfileIsLinkedToItsUserByUserIdAndMirrorsTheirAccess(): void
    {
        $business = $this->createBusiness('Sunny Panels', 'Solar');
        $user = $this->createUser('fitter@sunny.example', PortalType::Installer, RoleType::Staff, business: $business);

        $profile = $this->profileOf($user);

        // Its own UUID v4, and user_id pointing at the user.
        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', (string) $profile->getId());
        self::assertNotSame($user->getId(), $profile->getId());
        self::assertSame(
            $user->getId(),
            $this->entityManager()->getConnection()->fetchOne('SELECT user_id FROM profiles WHERE id = ?', [$profile->getId()]),
        );
        self::assertSame(PortalType::Installer, $profile->portalType());
        self::assertSame(RoleType::Staff, $profile->roleType());
        self::assertSame('Sunny Panels', $profile->getBusiness()?->getName());
        self::assertNull($profile->getName());
        self::assertNull($profile->getPhoneNumber());
        self::assertNotNull($profile->getCreatedAt());
    }

    #[Test]
    public function theSettingsPopupReadsTheProfile(): void
    {
        $business = $this->createBusiness('Sunny Panels', 'Solar');
        $this->actingAs(new AuthenticatedUser(
            $this->createUser('fitter@sunny.example', PortalType::Installer, RoleType::Admin, business: $business),
        ));

        $this->putJson('/api/profile', ['name' => 'Sam Fitter', 'phone' => '07700 900123'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Sam Fitter')
            ->assertJsonPath('data.phone', '07700 900123')
            ->assertJsonPath('data.portalAccess.label', 'Installer')
            ->assertJsonPath('data.role.label', 'Admin')
            ->assertJsonPath('data.business.name', 'Sunny Panels');

        $this->getJson('/api/auth/session')->assertJsonPath('data.user.name', 'Sam Fitter');
    }

    #[Test]
    public function managementProfilesHaveNoBusiness(): void
    {
        $profile = $this->profileOf($this->createUser('manager@example.com', PortalType::Management, RoleType::Staff));

        self::assertSame(PortalType::Management, $profile->portalType());
        self::assertNull($profile->getBusiness());
    }

    #[Test]
    public function addingAndEditingUsersKeepsTheirProfileInStep(): void
    {
        $acme = $this->createBusiness('Acme Installs');
        $bolt = $this->createBusiness('Bolt Solar');
        $this->actingAs(new AuthenticatedUser(
            $this->createUser('boss@example.com', PortalType::Management, RoleType::SuperAdmin),
        ));

        $id = $this->postJson('/api/management/users', [
            'email' => 'new@example.com', 'portal' => 'installer', 'role' => 'staff', 'business_id' => $acme->getId(),
        ])->assertCreated()->json('data.id');

        $user = $this->app->make(UsersMapperInterface::class)->findOrFail($id);
        self::assertSame('Acme Installs', $this->profileOf($user)->getBusiness()?->getName());

        $this->putJson("/api/management/users/{$id}", [
            'email' => 'new@example.com', 'portal' => 'installer', 'role' => 'admin', 'business_id' => $bolt->getId(),
        ])->assertOk();

        $this->clearIdentityMap();
        $profile = $this->profileOf($this->app->make(UsersMapperInterface::class)->findOrFail($id));
        self::assertSame(RoleType::Admin, $profile->roleType());
        self::assertSame('Bolt Solar', $profile->getBusiness()?->getName());
    }

    #[Test]
    public function aUserHasAtMostOneProfile(): void
    {
        $user = $this->createUser();

        $this->expectException(\Doctrine\DBAL\Exception\UniqueConstraintViolationException::class);

        $this->entityManager()->getConnection()->insert('profiles', [
            'id' => '00000000-0000-4000-8000-000000000009',
            'user_id' => $user->getId(),
            'portal_access' => 1,
            'role' => 3,
            'created_at' => '2026-01-01 00:00:00',
        ]);
    }

    #[Test]
    public function deletingAUserDeletesTheirProfile(): void
    {
        $user = $this->createUser();
        $profiles = $this->app->make(ProfilesMapperInterface::class);
        self::assertSame(1, $profiles->count());

        $this->app->make(UsersMapperInterface::class)->delete($user);
        $this->clearIdentityMap();

        self::assertSame(0, $profiles->count());
    }

    private function profileOf(User $user): Profile
    {
        $profile = $this->app->make(ProfilesMapperInterface::class)->findForUser($user);
        self::assertNotNull($profile);

        return $profile;
    }
}
