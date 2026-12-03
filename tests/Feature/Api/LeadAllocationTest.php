<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\EnquiriesMapperInterface;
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
 * Assigning leads to installer businesses: Management only, checked on the
 * server. Assigning makes the lead Allocated and visible to that business
 * only; unassigning makes it Unallocated again.
 */
final class LeadAllocationTest extends DoctrineTestCase
{
    private Business $sunny;

    private Business $warm;

    private Enquiry $lead;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sunny = $this->createBusiness('Sunny Panels', 'Solar');
        $this->warm = $this->createBusiness('Warm Homes', 'Boiler');
        $this->lead = $this->createEnquiry('Sam Client', 'sam@client.example', 'Solar');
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
    public function managementAssignsALeadToABusiness(RoleType $role): void
    {
        $this->actAs($this->createUser('manager@example.com', PortalType::Management, $role));

        $this->putJson($this->url(), ['business_id' => $this->sunny->getId()])
            ->assertOk()
            ->assertJsonPath('data.business.name', 'Sunny Panels')
            ->assertJsonPath('data.status.label', 'Allocated');

        $this->clearIdentityMap();
        $stored = $this->app->make(EnquiriesMapperInterface::class)->findOrFail((int) $this->lead->getId());
        self::assertSame('Sunny Panels', $stored->getBusiness()?->getName());
        self::assertSame(LeadStatusType::Allocated, $stored->statusType());
    }

    #[Test]
    public function anyBusinessCanBeChosenWhateverItsType(): void
    {
        $this->actAs($this->createUser('manager@example.com', PortalType::Management, RoleType::Admin));

        // A Solar lead given to a Boiler business: allowed, type no longer decides.
        $this->putJson($this->url(), ['business_id' => $this->warm->getId()])
            ->assertOk()
            ->assertJsonPath('data.business.name', 'Warm Homes');
    }

    #[Test]
    public function reassigningMovesTheLeadBetweenBusinesses(): void
    {
        $this->actAs($this->createUser('manager@example.com', PortalType::Management, RoleType::Admin));
        $this->putJson($this->url(), ['business_id' => $this->sunny->getId()])->assertOk();
        $this->putJson($this->url(), ['business_id' => $this->warm->getId()])->assertOk();

        $this->actAs($this->createUser('fitter@sunny.example', PortalType::Installer, RoleType::Staff, business: $this->sunny));
        $this->getJson('/api/installer/leads')->assertJsonCount(0, 'data');

        $this->actAs($this->createUser('fitter@warm.example', PortalType::Installer, RoleType::Staff, business: $this->warm));
        $this->getJson('/api/installer/leads')->assertJsonPath('data.*.customer.name', ['Sam Client']);
    }

    #[Test]
    public function unassigningMakesTheLeadUnallocatedAgain(): void
    {
        $this->actAs($this->createUser('manager@example.com', PortalType::Management, RoleType::Admin));
        $this->putJson($this->url(), ['business_id' => $this->sunny->getId()])->assertOk();

        $this->putJson($this->url(), ['business_id' => null])
            ->assertOk()
            ->assertJsonPath('data.business', null)
            ->assertJsonPath('data.status.label', 'Unallocated');
    }

    #[Test]
    public function theBusinessMustExistAndBeGiven(): void
    {
        $this->actAs($this->createUser('manager@example.com', PortalType::Management, RoleType::Admin));

        $this->putJson($this->url(), ['business_id' => '00000000-0000-4000-8000-000000000000'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.business_id.0', 'Choose a business from the list.');
        $this->putJson($this->url(), ['business_id' => 'nope'])->assertUnprocessable();
        $this->putJson($this->url(), [])->assertUnprocessable();
    }

    #[Test]
    public function unknownLeadsAreNotFound(): void
    {
        $this->actAs($this->createUser('manager@example.com', PortalType::Management, RoleType::Admin));

        $this->putJson('/api/management/leads/999999/allocation', ['business_id' => $this->sunny->getId()])->assertNotFound();
    }

    /**
     * @return array<string, array{RoleType}>
     */
    public static function installerRoles(): array
    {
        return ['admin' => [RoleType::Admin], 'staff' => [RoleType::Staff], 'super admin' => [RoleType::SuperAdmin]];
    }

    #[Test]
    #[DataProvider('installerRoles')]
    public function installersCantAssignLeads(RoleType $role): void
    {
        $this->lead->allocate($this->sunny, $this->lead->getStatus());
        $this->app->make(EnquiriesMapperInterface::class)->update($this->lead);
        $this->actAs($this->createUser('fitter@sunny.example', PortalType::Installer, $role, business: $this->sunny));

        $this->putJson($this->url(), ['business_id' => $this->warm->getId()])->assertForbidden();

        $this->clearIdentityMap();
        self::assertSame(
            'Sunny Panels',
            $this->app->make(EnquiriesMapperInterface::class)->findOrFail((int) $this->lead->getId())->getBusiness()?->getName(),
        );
    }

    #[Test]
    public function guestsCantAssignLeads(): void
    {
        $this->putJson($this->url(), ['business_id' => $this->sunny->getId()])->assertUnauthorized();
    }

    private function url(): string
    {
        return "/api/management/leads/{$this->lead->getId()}/allocation";
    }

    private function actAs(User $user): void
    {
        $this->actingAs(new AuthenticatedUser($user));
    }
}
