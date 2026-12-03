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
 * The Leads page: which enquiries each user sees is decided on the server.
 * Management sees every enquiry; installers see only those Management has
 * assigned to their business (the business's type no longer matters).
 */
final class LeadsTest extends DoctrineTestCase
{
    private Business $sunny;

    private Business $warm;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sunny = $this->createBusiness('Sunny Panels', 'Solar');
        $this->warm = $this->createBusiness('Warm Homes', 'Boiler');

        $this->createEnquiry('Sol One', 'sol1@client.example', 'Solar', $this->sunny);
        $this->createEnquiry('Boil One', 'boil@client.example', 'Boiler', $this->warm);
        $this->createEnquiry('Sol Two', 'sol2@client.example', 'Solar');
    }

    /**
     * @return array<string, array{RoleType}>
     */
    public static function managementRoles(): array
    {
        return [
            'super admin' => [RoleType::SuperAdmin],
            'admin' => [RoleType::Admin],
            'staff' => [RoleType::Staff],
        ];
    }

    #[Test]
    #[DataProvider('managementRoles')]
    public function managementSeesEveryLeadNewestFirstAndCanAssign(RoleType $role): void
    {
        $this->actAs($this->createUser('manager@example.com', PortalType::Management, $role));

        $this->getJson('/api/management/leads')
            ->assertOk()
            ->assertJsonPath('data.*.customer.name', ['Sol Two', 'Boil One', 'Sol One'])
            ->assertJsonPath('data.0.status.label', 'Unallocated')
            ->assertJsonPath('data.0.business', null)
            ->assertJsonPath('data.0.source', 'form/site')
            ->assertJsonPath('data.1.status.label', 'Allocated')
            ->assertJsonPath('data.1.business.name', 'Warm Homes')
            ->assertJsonPath('meta.seesEverything', true)
            ->assertJsonPath('meta.canAllocate', true)
            ->assertJsonPath('meta.businesses.*.name', ['Sunny Panels', 'Warm Homes']);
    }

    /**
     * @return array<string, array{RoleType}>
     */
    public static function installerRoles(): array
    {
        return ['admin' => [RoleType::Admin], 'staff' => [RoleType::Staff]];
    }

    #[Test]
    #[DataProvider('installerRoles')]
    public function installersOnlySeeLeadsAssignedToTheirBusiness(RoleType $role): void
    {
        $this->actAs($this->createUser('fitter@example.com', PortalType::Installer, $role, business: $this->sunny));

        // "Sol Two" is a Solar enquiry too, but it isn't assigned to them.
        $this->getJson('/api/installer/leads')
            ->assertOk()
            ->assertJsonPath('data.*.customer.name', ['Sol One'])
            ->assertJsonPath('data.0.customer.email', 'sol1@client.example')
            ->assertJsonPath('data.0.customer.postcode', 'CL1 1NT')
            ->assertJsonPath('meta.seesEverything', false)
            ->assertJsonPath('meta.business', 'Sunny Panels')
            ->assertJsonPath('meta.canAllocate', false)
            ->assertJsonPath('meta.businesses', []);
    }

    #[Test]
    public function installersWithoutABusinessSeeNoLeads(): void
    {
        $this->actAs($this->createUser('fitter@example.com', PortalType::Installer, RoleType::Staff));

        $this->getJson('/api/installer/leads')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.business', null);
    }

    #[Test]
    public function aLimitReturnsJustTheNewestLeads(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            $this->createEnquiry("Extra {$i}", "extra{$i}@client.example", 'Kitchen');
        }

        $this->actAs($this->createUser('manager@example.com', PortalType::Management, RoleType::Staff));

        $this->getJson('/api/management/leads?limit=5')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0.customer.name', 'Extra 6');

        // The limit never widens the scope.
        $this->actAs($this->createUser('fitter@example.com', PortalType::Installer, RoleType::Staff, business: $this->sunny));
        $this->getJson('/api/installer/leads?limit=5')->assertJsonPath('data.*.customer.name', ['Sol One']);
    }

    #[Test]
    public function installersCantUseTheManagementLeadsList(): void
    {
        $this->actAs($this->createUser('fitter@example.com', PortalType::Installer, RoleType::Admin, business: $this->sunny));

        $this->getJson('/api/management/leads')
            ->assertForbidden()
            ->assertJsonPath('redirectTo', '/installer/home');
    }

    #[Test]
    public function guestsAreAskedToSignIn(): void
    {
        $this->getJson('/api/management/leads')->assertUnauthorized();
    }

    private function actAs(User $user): void
    {
        $this->actingAs(new AuthenticatedUser($user));
    }
}
