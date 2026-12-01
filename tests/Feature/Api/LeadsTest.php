<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\EnquiriesMapperInterface;
use App\Entities\Enquiry;
use App\Entities\User;
use App\Enums\PortalType;
use App\Enums\RoleType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * The Leads page: which enquiries each user sees is decided on the server.
 * Management sees every enquiry; installers see only those whose home
 * improvement is their business's type.
 */
final class LeadsTest extends DoctrineTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->enquiry('Sol One', 'Solar');
        $this->enquiry('Boil One', 'Boiler');
        $this->enquiry('Sol Two', 'Solar');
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
    public function managementSeesEveryLeadNewestFirst(RoleType $role): void
    {
        $this->actAs($this->createUser('manager@example.com', PortalType::Management, $role));

        $this->getJson('/api/management/leads')
            ->assertOk()
            ->assertJsonPath('data.*.name', ['Sol Two', 'Boil One', 'Sol One'])
            ->assertJsonPath('meta.seesEverything', true);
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
    public function installersOnlySeeLeadsOfTheirBusinessesType(RoleType $role): void
    {
        $business = $this->createBusiness('Sunny Panels', 'Solar');
        $this->actAs($this->createUser('fitter@example.com', PortalType::Installer, $role, business: $business));

        $this->getJson('/api/installer/leads')
            ->assertOk()
            ->assertJsonPath('data.*.name', ['Sol Two', 'Sol One'])
            ->assertJsonPath('data.0.homeImprovement.name', 'Solar')
            ->assertJsonPath('meta.seesEverything', false)
            ->assertJsonPath('meta.business', 'Sunny Panels')
            ->assertJsonPath('meta.homeImprovement', 'Solar');
    }

    #[Test]
    public function changingABusinessesTypeChangesItsLeads(): void
    {
        $business = $this->createBusiness('Warm Homes', 'Boiler');
        $this->actAs($this->createUser('fitter@example.com', PortalType::Installer, RoleType::Staff, business: $business));

        $this->getJson('/api/installer/leads')->assertJsonPath('data.*.name', ['Boil One']);
    }

    #[Test]
    public function installersWithoutABusinessSeeNoLeads(): void
    {
        $this->actAs($this->createUser('fitter@example.com', PortalType::Installer, RoleType::Staff));

        $this->getJson('/api/installer/leads')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.homeImprovement', null);
    }

    #[Test]
    public function installersCantUseTheManagementLeadsList(): void
    {
        $business = $this->createBusiness('Sunny Panels', 'Solar');
        $this->actAs($this->createUser('fitter@example.com', PortalType::Installer, RoleType::Admin, business: $business));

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

    private function enquiry(string $name, string $improvement): void
    {
        $this->app->make(EnquiriesMapperInterface::class)->insert(
            new Enquiry($name, strtolower(str_replace(' ', '', $name)) . '@example.com', '01234 567890', $this->homeImprovement($improvement)),
        );
    }
}
