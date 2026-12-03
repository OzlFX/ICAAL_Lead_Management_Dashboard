<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\BusinessesMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\Business;
use App\Entities\User;
use App\Enums\PortalType;
use App\Enums\RoleType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * Archived businesses on the Installers page: listed by
 * GET /api/management/businesses/archived and brought back by
 * POST /api/management/businesses/{id}/restore. Management Super Admins
 * and Admins only.
 */
final class BusinessRestoreTest extends DoctrineTestCase
{
    private Business $sunny;

    private Business $warm;

    private User $sunnyFitter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sunny = $this->createBusiness('Sunny Panels', 'Solar');
        $this->warm = $this->createBusiness('Warm Homes', 'Boiler');
        $this->sunnyFitter = $this->createUser('fitter@sunny.example', PortalType::Installer, RoleType::Staff, business: $this->sunny);
    }

    /**
     * @return array<string, array{RoleType}>
     */
    public static function managers(): array
    {
        return ['super admin' => [RoleType::SuperAdmin], 'admin' => [RoleType::Admin]];
    }

    #[Test]
    #[DataProvider('managers')]
    public function archivedBusinessesAreListedAndCanBeRestored(RoleType $role): void
    {
        $this->actAs($this->createUser('manager@icaal.example', PortalType::Management, $role));
        $this->deleteJson("/api/management/businesses/{$this->sunny->getId()}")->assertOk();

        $this->getJson('/api/management/businesses/archived')
            ->assertOk()
            ->assertJsonPath('data.*.businessName', ['Sunny Panels'])
            ->assertJsonPath('data.0.archived', true);

        $this->postJson("/api/management/businesses/{$this->sunny->getId()}/restore")
            ->assertOk()
            ->assertJsonPath('data.businessName', 'Sunny Panels')
            ->assertJsonPath('data.archived', false)
            ->assertJsonPath('data.archivedAt', null);

        $this->getJson('/api/management/businesses')->assertJsonPath('data.*.businessName', ['Sunny Panels', 'Warm Homes']);
        $this->getJson('/api/management/businesses/archived')->assertJsonCount(0, 'data');

        // Its accounts stay disabled until enabled from its users.
        $this->clearIdentityMap();
        self::assertNull($this->app->make(UsersMapperInterface::class)->findActive((string) $this->sunnyFitter->getId()));
        $this->getJson("/api/management/businesses/{$this->sunny->getId()}/users")
            ->assertJsonPath('data.0.email', 'fitter@sunny.example')
            ->assertJsonPath('data.0.disabled', true);
    }

    #[Test]
    public function onlyArchivedBusinessesCanBeRestored(): void
    {
        $this->actAs($this->createUser('manager@icaal.example', PortalType::Management, RoleType::Admin));

        $this->postJson("/api/management/businesses/{$this->warm->getId()}/restore")->assertNotFound();
        $this->postJson('/api/management/businesses/00000000-0000-4000-8000-000000000000/restore')->assertNotFound();
    }

    /**
     * @return array<string, array{PortalType, RoleType}>
     */
    public static function everyoneElse(): array
    {
        return [
            'management staff' => [PortalType::Management, RoleType::Staff],
            'installer admin' => [PortalType::Installer, RoleType::Admin],
            'installer staff' => [PortalType::Installer, RoleType::Staff],
        ];
    }

    #[Test]
    #[DataProvider('everyoneElse')]
    public function nobodyElseCanListOrRestoreArchivedBusinesses(PortalType $portal, RoleType $role): void
    {
        $this->sunny->archive();
        $this->app->make(BusinessesMapperInterface::class)->update($this->sunny);
        $this->actAs($this->createUser('someone@example.com', $portal, $role, business: $portal === PortalType::Installer ? $this->warm : null));

        $this->getJson('/api/management/businesses/archived')->assertForbidden();
        $this->postJson("/api/management/businesses/{$this->sunny->getId()}/restore")->assertForbidden();

        $this->clearIdentityMap();
        self::assertTrue($this->app->make(BusinessesMapperInterface::class)->findOrFail((string) $this->sunny->getId())->isArchived());
    }

    #[Test]
    public function guestsAreAskedToSignIn(): void
    {
        $this->getJson('/api/management/businesses/archived')->assertUnauthorized();
        $this->postJson("/api/management/businesses/{$this->sunny->getId()}/restore")->assertUnauthorized();
    }

    private function actAs(User $user): void
    {
        $this->actingAs(new AuthenticatedUser($user));
    }
}
