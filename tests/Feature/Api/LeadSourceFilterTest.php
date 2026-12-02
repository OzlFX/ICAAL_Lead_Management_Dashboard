<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Entities\Business;
use App\Entities\User;
use App\Enums\LeadStatusType;
use App\Enums\PortalType;
use App\Enums\RoleType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * Filtering the Leads list by source (?source=). Every role may filter, but
 * only ever within the leads their LeadScope allows, and the Source
 * options (meta.sourceFilters) only list sources among those leads.
 */
final class LeadSourceFilterTest extends DoctrineTestCase
{
    private Business $sunny;

    private Business $warm;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sunny = $this->createBusiness('Sunny Panels', 'Solar');
        $this->warm = $this->createBusiness('Warm Homes', 'Boiler');

        $this->createEnquiry('Fay Form', 'fay@client.example', 'Solar', $this->sunny);
        $this->createEnquiry('Pam Phone', 'pam@client.example', 'Solar', $this->sunny, source: 'phone');
        $this->createEnquiry('Ray Referral', 'ray@client.example', 'Boiler', $this->warm, source: 'referral');
        $this->createEnquiry('Una Phone', 'una@client.example', 'Solar', source: 'phone');
    }

    /**
     * @return array<string, array{RoleType}>
     */
    public static function managementRoles(): array
    {
        return ['super admin' => [RoleType::SuperAdmin], 'admin' => [RoleType::Admin], 'staff' => [RoleType::Staff]];
    }

    #[Test]
    #[DataProvider('managementRoles')]
    public function managementFiltersEveryLeadBySource(RoleType $role): void
    {
        $this->actAs($this->createUser('manager@icaal.example', PortalType::Management, $role));

        $this->getJson('/api/management/leads?source=phone')
            ->assertOk()
            ->assertJsonPath('data.*.customer.name', ['Una Phone', 'Pam Phone'])
            ->assertJsonPath('meta.sourceFilters', ['form/site', 'phone', 'referral']);
        $this->getJson('/api/management/leads?source=form/site')->assertJsonPath('data.*.customer.name', ['Fay Form']);
        $this->getJson('/api/management/leads')->assertJsonCount(4, 'data');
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
    public function installersOnlyFilterAndSeeSourcesOfTheirOwnLeads(RoleType $role): void
    {
        $this->actAs($this->createUser('fitter@sunny.example', PortalType::Installer, $role, business: $this->sunny));

        // "referral" is only on Warm Homes' lead, so Sunny isn't offered it.
        $this->getJson('/api/installer/leads')->assertJsonPath('meta.sourceFilters', ['form/site', 'phone']);

        // The unassigned "phone" lead never shows up.
        $this->getJson('/api/installer/leads?source=phone')->assertJsonPath('data.*.customer.name', ['Pam Phone']);
        $this->getJson('/api/installer/leads?source=referral')->assertOk()->assertJsonCount(0, 'data');
    }

    #[Test]
    public function sourceAndStatusFiltersCombine(): void
    {
        $this->actAs($this->createUser('manager@icaal.example', PortalType::Management, RoleType::Admin));

        $this->getJson('/api/management/leads?source=phone&status=allocated')
            ->assertJsonPath('data.*.customer.name', ['Pam Phone']);
        $this->getJson('/api/management/leads?source=phone&status=' . LeadStatusType::Unallocated->slug())
            ->assertJsonPath('data.*.customer.name', ['Una Phone']);
    }

    #[Test]
    public function installersWithoutABusinessGetNothing(): void
    {
        $this->actAs($this->createUser('loner@example.com', PortalType::Installer, RoleType::Staff));

        $this->getJson('/api/installer/leads?source=phone')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.sourceFilters', []);
    }

    #[Test]
    public function anEmptyOrUnknownSourceIsHarmless(): void
    {
        $this->actAs($this->createUser('manager@icaal.example', PortalType::Management, RoleType::Admin));

        $this->getJson('/api/management/leads?source=')->assertJsonCount(4, 'data');
        $this->getJson('/api/management/leads?source=carrier-pigeon')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/management/leads?source=' . str_repeat('a', 256))->assertUnprocessable();
    }

    #[Test]
    public function guestsGetNothing(): void
    {
        $this->getJson('/api/management/leads?source=phone')->assertUnauthorized();
    }

    private function actAs(User $user): void
    {
        $this->actingAs(new AuthenticatedUser($user));
    }
}
