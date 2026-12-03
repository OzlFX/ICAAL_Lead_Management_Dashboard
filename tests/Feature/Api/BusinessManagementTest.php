<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\BusinessesMapperInterface;
use App\Enums\PortalType;
use App\Enums\RoleType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * The Installers page API (businesses): Management Super Admins and Admins only, checked
 * on the server.
 */
final class BusinessManagementTest extends DoctrineTestCase
{
    /**
     * @return array<string, array{PortalType, RoleType}>
     */
    public static function everyoneElse(): array
    {
        return [
            'management staff' => [PortalType::Management, RoleType::Staff],
            'installer admin' => [PortalType::Installer, RoleType::Admin],
            'installer staff' => [PortalType::Installer, RoleType::Staff],
            'installer super admin' => [PortalType::Installer, RoleType::SuperAdmin],
        ];
    }

    #[Test]
    #[DataProvider('everyoneElse')]
    public function onlyManagementSuperAdminsAndAdminsCanUseIt(PortalType $portal, RoleType $role): void
    {
        $business = $this->createBusiness();
        $this->actingAs(new AuthenticatedUser($this->createUser('someone@example.com', $portal, $role, business: $business)));

        $this->getJson('/api/management/businesses')->assertForbidden();
        $this->postJson('/api/management/businesses', $this->details())->assertForbidden();
        $this->putJson("/api/management/businesses/{$business->getId()}", $this->details('Renamed'))->assertForbidden();
        $this->deleteJson("/api/management/businesses/{$business->getId()}")->assertForbidden();

        $this->clearIdentityMap();
        self::assertSame('Acme Installs', $this->businesses()->findOrFail((string) $business->getId())->getName());
    }

    #[Test]
    public function guestsAreAskedToSignIn(): void
    {
        $this->getJson('/api/management/businesses')->assertUnauthorized();
    }

    #[Test]
    public function superAdminsCreateListAndEditBusinesses(): void
    {
        $this->actAsSuperAdmin();

        $id = $this->postJson('/api/management/businesses', $this->details('Zed Heating'))
            ->assertCreated()
            ->assertJsonPath('data.businessName', 'Zed Heating')
            ->assertJsonPath('data.primaryContactEmail', 'jo@zed.example')
            ->assertJsonPath('data.postcode', 'ZE1 2AB')
            ->assertJsonPath('data.type.name', 'Boiler')
            ->json('data.id');

        $this->createBusiness('Acme Installs');

        $this->getJson('/api/management/businesses')
            ->assertOk()
            ->assertJsonPath('data.*.businessName', ['Acme Installs', 'Zed Heating'])
            ->assertJsonPath('meta.types.*.name', self::HOME_IMPROVEMENTS);

        $this->putJson("/api/management/businesses/{$id}", $this->details('Zed Heating Ltd', 'General'))
            ->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.businessName', 'Zed Heating Ltd')
            ->assertJsonPath('data.type.name', 'General');
    }

    #[Test]
    public function everyFieldIsRequired(): void
    {
        $this->actAsSuperAdmin()
            ->postJson('/api/management/businesses', ['primaryContactEmail' => 'nope'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'businessName', 'primaryContactName', 'primaryContactEmail', 'phone', 'address', 'postcode', 'typeId',
            ]);
    }

    #[Test]
    public function theTypeMustBeARealHomeImprovement(): void
    {
        $this->actAsSuperAdmin()
            ->postJson('/api/management/businesses', [...$this->details(), 'typeId' => 999])
            ->assertUnprocessable()
            ->assertJsonPath('errors.typeId.0', 'Choose an option from the list.');

        self::assertSame(0, $this->businesses()->count());
    }

    #[Test]
    public function unknownBusinessesAreNotFound(): void
    {
        $this->actAsSuperAdmin()
            ->putJson('/api/management/businesses/00000000-0000-4000-8000-000000000000', $this->details())
            ->assertNotFound();
    }

    private function actAsSuperAdmin(): self
    {
        return $this->actingAs(new AuthenticatedUser(
            $this->createUser('boss@example.com', PortalType::Management, RoleType::SuperAdmin),
        ));
    }

    /**
     * @return array<string, string|int|null>
     */
    private function details(string $name = 'Acme Installs', string $type = 'Boiler'): array
    {
        return [
            'businessName' => $name,
            'primaryContactName' => 'Jo Bloggs',
            'primaryContactEmail' => 'Jo@Zed.example',
            'phone' => '01234 567890',
            'address' => "2 Low Road\nCity",
            'postcode' => 'ze1 2ab',
            'typeId' => $this->homeImprovement($type)->getId(),
        ];
    }

    private function businesses(): BusinessesMapperInterface
    {
        return $this->app->make(BusinessesMapperInterface::class);
    }
}
