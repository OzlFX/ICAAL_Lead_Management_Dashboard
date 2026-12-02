<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\EnquiriesMapperInterface;
use App\Contracts\Mappers\LeadStatusesMapperInterface;
use App\Entities\Business;
use App\Entities\Enquiry;
use App\Entities\User;
use App\Enums\LeadStatusType;
use App\Enums\PortalType;
use App\Enums\RoleType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * Filtering the Leads list by status (?status=slug). Every role may filter,
 * but only within the leads their LeadScope allows; an unknown status is
 * refused.
 */
final class LeadStatusFilterTest extends DoctrineTestCase
{
    private Business $sunny;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sunny = $this->createBusiness('Sunny Panels', 'Solar');

        $this->createEnquiry('Una Unallocated', 'una@client.example');
        $this->createEnquiry('Al Located', 'al@client.example', 'Solar', $this->sunny);
        $this->withStatus($this->createEnquiry('Wynn Won', 'wynn@client.example', 'Solar', $this->sunny), LeadStatusType::Won);
        $this->withStatus($this->createEnquiry('Rae Rejected', 'rae@client.example'), LeadStatusType::Rejected);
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
    public function managementFiltersByStatus(RoleType $role): void
    {
        $this->actAs($this->createUser('manager@example.com', PortalType::Management, $role));

        $this->getJson('/api/management/leads?status=won')->assertOk()->assertJsonPath('data.*.customer.name', ['Wynn Won']);
        $this->getJson('/api/management/leads?status=rejected')->assertJsonPath('data.*.customer.name', ['Rae Rejected']);
        $this->getJson('/api/management/leads?status=unallocated')->assertJsonPath('data.*.customer.name', ['Una Unallocated']);
        $this->getJson('/api/management/leads?status=lost')->assertOk()->assertJsonCount(0, 'data');
    }

    #[Test]
    public function withoutAStatusEveryLeadIsListed(): void
    {
        $this->actAs($this->createUser('manager@example.com', PortalType::Management, RoleType::Staff));

        $this->getJson('/api/management/leads')->assertJsonCount(4, 'data');
        $this->getJson('/api/management/leads?status=')->assertJsonCount(4, 'data');
    }

    #[Test]
    public function theFilterWorksWithTheLimit(): void
    {
        $this->createEnquiry('Newer Won', 'newer@client.example');
        $this->withStatus($this->latestLead(), LeadStatusType::Won);
        $this->actAs($this->createUser('manager@example.com', PortalType::Management, RoleType::Staff));

        $this->getJson('/api/management/leads?status=won&limit=1')->assertJsonPath('data.*.customer.name', ['Newer Won']);
    }

    #[Test]
    public function unknownStatusesAreRefused(): void
    {
        $this->actAs($this->createUser('manager@example.com', PortalType::Management, RoleType::Admin));

        $this->getJson('/api/management/leads?status=finished')
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'Choose a status from the list.');
    }

    #[Test]
    public function managementIsSentTheFilterOptions(): void
    {
        $this->actAs($this->createUser('manager@example.com', PortalType::Management, RoleType::Staff));

        $this->getJson('/api/management/leads')->assertJsonPath(
            'meta.statusFilters',
            array_map(static fn (LeadStatusType $s): array => ['slug' => $s->slug(), 'label' => $s->label()], LeadStatusType::cases()),
        );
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
    public function installersFilterTheirOwnLeadsByStatus(RoleType $role): void
    {
        $this->actAs($this->createUser('fitter@sunny.example', PortalType::Installer, $role, business: $this->sunny));

        $this->getJson('/api/installer/leads')
            ->assertJsonCount(6, 'meta.statusFilters')
            ->assertJsonPath('data.*.customer.name', ['Wynn Won', 'Al Located']);
        $this->getJson('/api/installer/leads?status=won')->assertOk()->assertJsonPath('data.*.customer.name', ['Wynn Won']);
        $this->getJson('/api/installer/leads?status=allocated')->assertJsonPath('data.*.customer.name', ['Al Located']);
    }

    #[Test]
    public function theFilterNeverWidensAnInstallersLeads(): void
    {
        // Leads of another business, and ones not assigned at all, with every status.
        $warm = $this->createBusiness('Warm Homes', 'Boiler');
        $this->withStatus($this->createEnquiry('Other Won', 'other@client.example', 'Boiler', $warm), LeadStatusType::Won);
        $this->actAs($this->createUser('fitter@sunny.example', PortalType::Installer, RoleType::Admin, business: $this->sunny));

        foreach (LeadStatusType::cases() as $status) {
            $names = $this->getJson("/api/installer/leads?status={$status->slug()}")->assertOk()->json('data.*.customer.name');

            self::assertEmpty(array_intersect($names, ['Other Won', 'Una Unallocated', 'Rae Rejected']), $status->slug());
        }
    }

    #[Test]
    public function installersWithoutABusinessStillSeeNothing(): void
    {
        $this->actAs($this->createUser('fitter@example.com', PortalType::Installer, RoleType::Staff));

        $this->getJson('/api/installer/leads?status=unallocated')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/installer/leads?status=rejected')->assertOk()->assertJsonCount(0, 'data');
    }

    #[Test]
    public function guestsCantListLeads(): void
    {
        $this->getJson('/api/management/leads?status=won')->assertUnauthorized();
    }

    private function withStatus(Enquiry $enquiry, LeadStatusType $status): void
    {
        $enquiry->changeStatus($this->app->make(LeadStatusesMapperInterface::class)->findOrFail($status->value));
        $this->app->make(EnquiriesMapperInterface::class)->update($enquiry);
    }

    private function latestLead(): Enquiry
    {
        return $this->app->make(EnquiriesMapperInterface::class)->findNewestFirst(1)[0];
    }

    private function actAs(User $user): void
    {
        $this->actingAs(new AuthenticatedUser($user));
    }
}
