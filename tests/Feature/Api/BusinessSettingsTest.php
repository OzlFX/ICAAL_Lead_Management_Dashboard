<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\BusinessesMapperInterface;
use App\Entities\Business;
use App\Entities\User;
use App\Enums\PortalType;
use App\Enums\RoleType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * The installer's own business (/api/installer/business): every installer
 * with a business sees all its details (dashboard card); only its admins
 * change the lead email (Business settings). There's no business id in the
 * URL, so no other business is reachable.
 */
final class BusinessSettingsTest extends DoctrineTestCase
{
    private Business $sunny;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sunny = $this->createBusiness('Sunny Panels', 'Solar');
    }

    #[Test]
    public function installerAdminsSeeAndChangeTheirBusinessesLeadEmail(): void
    {
        $this->actAs($this->createUser('admin@sunny.example', PortalType::Installer, RoleType::Admin, business: $this->sunny));

        $this->getJson('/api/installer/business')
            ->assertOk()
            ->assertJsonPath('data.businessName', 'Sunny Panels')
            ->assertJsonPath('data.type.name', 'Solar')
            ->assertJsonPath('data.customLeadEmail', null)
            ->assertJsonPath('data.leadEmail', 'pat@sunnypanels.example');

        $this->putJson('/api/installer/business', ['leadEmail' => 'Leads@Sunny.example'])
            ->assertOk()
            ->assertJsonPath('data.customLeadEmail', 'leads@sunny.example')
            ->assertJsonPath('data.leadEmail', 'leads@sunny.example');

        // Empty goes back to the primary contact email.
        $this->putJson('/api/installer/business', ['leadEmail' => null])
            ->assertOk()
            ->assertJsonPath('data.leadEmail', 'pat@sunnypanels.example');
    }

    #[Test]
    public function anInvalidEmailIsRejected(): void
    {
        $this->actAs($this->createUser('admin@sunny.example', PortalType::Installer, RoleType::Admin, business: $this->sunny));

        $this->putJson('/api/installer/business', ['leadEmail' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['leadEmail']);
    }

    #[Test]
    public function adminsOnlyEverChangeTheirOwnBusiness(): void
    {
        $other = $this->createBusiness('Other Solar', 'Solar');
        $this->actAs($this->createUser('admin@sunny.example', PortalType::Installer, RoleType::Admin, business: $this->sunny));

        $this->putJson('/api/installer/business', ['leadEmail' => 'leads@sunny.example', 'id' => $other->getId()])->assertOk();

        $this->clearIdentityMap();
        $businesses = $this->app->make(BusinessesMapperInterface::class);
        self::assertNull($businesses->findOrFail((string) $other->getId())->getCustomLeadEmail());
        self::assertSame('leads@sunny.example', $businesses->findOrFail((string) $this->sunny->getId())->getCustomLeadEmail());
    }

    /**
     * @return array<string, array{RoleType}>
     */
    public static function installerRoles(): array
    {
        return ['super admin' => [RoleType::SuperAdmin], 'admin' => [RoleType::Admin], 'staff' => [RoleType::Staff]];
    }

    #[Test]
    #[DataProvider('installerRoles')]
    public function everyInstallerWithABusinessSeesAllItsDetails(RoleType $role): void
    {
        $this->actAs($this->createUser('someone@sunny.example', PortalType::Installer, $role, business: $this->sunny));

        $this->getJson('/api/installer/business')
            ->assertOk()
            ->assertExactJson(['data' => [
                'businessName' => 'Sunny Panels',
                'type' => ['id' => $this->sunny->getType()->getId(), 'name' => 'Solar'],
                'primaryContactName' => 'Pat Contact',
                'primaryContactEmail' => 'pat@sunnypanels.example',
                'phone' => '01234 567890',
                'address' => "1 High Street\nTown",
                'postcode' => 'AB1 2CD',
                'customLeadEmail' => null,
                'leadEmail' => 'pat@sunnypanels.example',
            ]]);
    }

    #[Test]
    public function staffSeeTheirBusinessButCantChangeIt(): void
    {
        $this->actAs($this->createUser('staff@sunny.example', PortalType::Installer, RoleType::Staff, business: $this->sunny));

        $this->getJson('/api/installer/business')->assertOk();
        $this->putJson('/api/installer/business', ['leadEmail' => 'hijack@example.com'])->assertForbidden();

        $this->clearIdentityMap();
        self::assertNull($this->app->make(BusinessesMapperInterface::class)->findOrFail((string) $this->sunny->getId())->getCustomLeadEmail());
    }

    #[Test]
    public function guestsGetNothing(): void
    {
        $this->getJson('/api/installer/business')->assertUnauthorized();
        $this->putJson('/api/installer/business', ['leadEmail' => 'x@example.com'])->assertUnauthorized();
    }

    /**
     * @return array<string, array{PortalType, RoleType, bool}>
     */
    public static function everyoneElse(): array
    {
        return [
            'installer staff without a business' => [PortalType::Installer, RoleType::Staff, false],
            'installer admin without a business' => [PortalType::Installer, RoleType::Admin, false],
            'management super admin' => [PortalType::Management, RoleType::SuperAdmin, false],
            'management admin' => [PortalType::Management, RoleType::Admin, false],
        ];
    }

    #[Test]
    #[DataProvider('everyoneElse')]
    public function nobodyElseCanUseIt(PortalType $portal, RoleType $role, bool $withBusiness): void
    {
        $this->actAs($this->createUser('someone@example.com', $portal, $role, business: $withBusiness ? $this->sunny : null));

        $this->getJson('/api/installer/business')->assertForbidden();
        $this->putJson('/api/installer/business', ['leadEmail' => 'hijack@example.com'])->assertForbidden();

        $this->clearIdentityMap();
        self::assertNull($this->app->make(BusinessesMapperInterface::class)->findOrFail((string) $this->sunny->getId())->getCustomLeadEmail());
    }

    private function actAs(User $user): void
    {
        $this->actingAs(new AuthenticatedUser($user));
    }
}
