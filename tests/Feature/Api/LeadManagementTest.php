<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\BusinessesMapperInterface;
use App\Contracts\Mappers\CustomersMapperInterface;
use App\Contracts\Mappers\EnquiriesMapperInterface;
use App\Contracts\Mappers\LeadNotesMapperInterface;
use App\Contracts\Mappers\LeadStatusChangesMapperInterface;
use App\Entities\Business;
use App\Entities\Enquiry;
use App\Entities\LeadNote;
use App\Entities\User;
use App\Enums\LeadStatusType;
use App\Enums\PortalType;
use App\Enums\RoleType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * Management adds, edits and deletes leads on the Leads page
 * (POST /api/management/leads, PUT|DELETE /api/management/leads/{id}),
 * behind "portal.can:management,manage-leads": every Management role.
 * Installers can't: they have no such routes, and the Management ones
 * refuse them.
 */
final class LeadManagementTest extends DoctrineTestCase
{
    private Business $sunny;

    private Enquiry $lead;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sunny = $this->createBusiness('Sunny Panels', 'Solar');
        $this->lead = $this->createEnquiry('Sam Solar', 'sam@client.example', 'Solar', $this->sunny, 'Panels please');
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
    public function managementAddsALead(RoleType $role): void
    {
        $manager = $this->actAs(PortalType::Management, $role);

        $this->postJson('/api/management/leads', $this->details())
            ->assertCreated()
            ->assertJsonPath('data.customer.name', 'Kim Kitchen')
            ->assertJsonPath('data.customer.postcode', 'KI1 1TC')
            ->assertJsonPath('data.homeImprovement.name', 'Kitchen')
            ->assertJsonPath('data.source', 'phone')
            ->assertJsonPath('data.details', 'New kitchen')
            ->assertJsonPath('data.status.slug', 'unallocated')
            ->assertJsonPath('data.business', null);

        $this->getJson('/api/management/leads')
            ->assertJsonPath('data.0.customer.name', 'Kim Kitchen')
            ->assertJsonPath('meta.canManageLeads', true)
            ->assertJsonPath('meta.sourceFilters', ['form/site', 'phone']);

        $this->clearIdentityMap();
        $lead = $this->newest();
        $history = $this->app->make(LeadStatusChangesMapperInterface::class)->findForEnquiry($lead);
        self::assertCount(1, $history);
        self::assertSame($manager->getId(), $history[0]->getChangedBy()?->getId());
    }

    #[Test]
    public function aNewLeadCanBeAssignedStraightAway(): void
    {
        $this->actAs(PortalType::Management, RoleType::Staff);

        $this->postJson('/api/management/leads', [...$this->details(), 'business_id' => $this->sunny->getId()])
            ->assertCreated()
            ->assertJsonPath('data.status.slug', 'allocated')
            ->assertJsonPath('data.business.name', 'Sunny Panels');

        $this->clearIdentityMap();
        $statuses = array_map(
            static fn ($c) => $c->statusType(),
            $this->app->make(LeadStatusChangesMapperInterface::class)->findForEnquiry($this->newest()),
        );
        self::assertSame([LeadStatusType::Unallocated, LeadStatusType::Allocated], $statuses);
    }

    #[Test]
    public function invalidLeadsAreRefusedAndNothingIsSaved(): void
    {
        $this->actAs(PortalType::Management, RoleType::Admin);
        $count = $this->app->make(EnquiriesMapperInterface::class)->count();

        $this->postJson('/api/management/leads', ['email' => 'not-an-email', 'phone' => 'x'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'phone', 'address', 'postcode', 'homeImprovementId', 'source']);
        $this->postJson('/api/management/leads', [...$this->details(), 'homeImprovementId' => 999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['homeImprovementId']);
        $this->postJson('/api/management/leads', [...$this->details(), 'business_id' => '00000000-0000-4000-8000-000000000000'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.business_id.0', 'Choose a business from the list.');

        $archived = $this->createBusiness('Gone Ltd', 'Kitchen');
        $archived->archive();
        $this->app->make(BusinessesMapperInterface::class)->update($archived);
        $this->postJson('/api/management/leads', [...$this->details(), 'business_id' => $archived->getId()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['business_id']);

        self::assertSame($count, $this->app->make(EnquiriesMapperInterface::class)->count());
    }

    #[Test]
    #[DataProvider('managementRoles')]
    public function managementEditsALeadButNotItsStatusOrBusiness(RoleType $role): void
    {
        $this->actAs(PortalType::Management, $role);

        $this->putJson("/api/management/leads/{$this->lead->getId()}", $this->details())
            ->assertOk()
            ->assertJsonPath('data.customer.name', 'Kim Kitchen')
            ->assertJsonPath('data.customer.email', 'kim@client.example')
            ->assertJsonPath('data.homeImprovement.name', 'Kitchen')
            ->assertJsonPath('data.source', 'phone')
            ->assertJsonPath('data.details', 'New kitchen')
            ->assertJsonPath('data.status.slug', 'allocated')
            ->assertJsonPath('data.business.name', 'Sunny Panels');

        $customerId = (string) $this->lead->getCustomer()->getId();
        $this->clearIdentityMap();
        $lead = $this->app->make(EnquiriesMapperInterface::class)->findOrFail((int) $this->lead->getId());
        // A new email: the same customer, with their details changed.
        self::assertSame($customerId, (string) $lead->getCustomer()->getId());
        self::assertSame('Kim Kitchen', $lead->getCustomer()->getName());
        self::assertSame('kim@client.example', $lead->getCustomer()->getEmail());
        self::assertSame('Kitchen', $lead->getHomeImprovement()->getName());
    }

    #[Test]
    public function addingALeadForAKnownEmailUpdatesThatCustomer(): void
    {
        $this->actAs(PortalType::Management, RoleType::Staff);
        $customerId = (string) $this->lead->getCustomer()->getId();

        $this->postJson('/api/management/leads', [...$this->details(), 'email' => ' SAM@Client.Example '])
            ->assertCreated()
            ->assertJsonPath('data.customer.email', 'sam@client.example')
            ->assertJsonPath('data.customer.name', 'Kim Kitchen');

        $this->clearIdentityMap();
        self::assertSame(1, $this->app->make(CustomersMapperInterface::class)->count());
        $customer = $this->app->make(CustomersMapperInterface::class)->findOrFail($customerId);
        self::assertSame('Kim Kitchen', $customer->getName());
        self::assertSame('KI1 1TC', $customer->getPostcode());
        self::assertSame($customerId, (string) $this->newest()->getCustomer()->getId());
    }

    #[Test]
    public function changingTheEmailToAnotherCustomersMovesTheLeadToThem(): void
    {
        $this->actAs(PortalType::Management, RoleType::Admin);
        $kim = $this->createEnquiry('Kim Old Name', 'kim@client.example', 'Kitchen')->getCustomer();
        $kimId = (string) $kim->getId();
        $samId = (string) $this->lead->getCustomer()->getId();

        // details() uses "Kim@Client.example": Kim's email, in another case.
        $this->putJson("/api/management/leads/{$this->lead->getId()}", $this->details())
            ->assertOk()
            ->assertJsonPath('data.customer.name', 'Kim Kitchen');

        $this->clearIdentityMap();
        $customers = $this->app->make(CustomersMapperInterface::class);
        $lead = $this->app->make(EnquiriesMapperInterface::class)->findOrFail((int) $this->lead->getId());
        self::assertSame($kimId, (string) $lead->getCustomer()->getId());
        self::assertSame('Kim Kitchen', $customers->findOrFail($kimId)->getName());
        // Sam had no other lead, so Sam's customer is gone.
        self::assertNull($customers->find($samId));
        self::assertSame(1, $customers->count());
    }

    #[Test]
    public function aCustomerWithOtherLeadsIsKeptWhenOneIsMovedOrDeleted(): void
    {
        $this->actAs(PortalType::Management, RoleType::SuperAdmin);
        $second = $this->createEnquiry('Sam Solar', 'sam@client.example', 'Boiler');
        $samId = (string) $this->lead->getCustomer()->getId();
        self::assertSame($samId, (string) $second->getCustomer()->getId());

        $this->deleteJson("/api/management/leads/{$second->getId()}")->assertNoContent();
        $this->clearIdentityMap();
        self::assertNotNull($this->app->make(CustomersMapperInterface::class)->find($samId));

        // Moved to Kim (details() has Kim's email): Sam still has the first lead.
        $kimId = (string) $this->createEnquiry('Kim', 'kim@client.example', 'Kitchen')->getCustomer()->getId();
        $third = $this->createEnquiry('Sam Solar', 'sam@client.example', 'Boiler');
        $this->putJson("/api/management/leads/{$third->getId()}", $this->details())->assertOk();
        $this->clearIdentityMap();

        $moved = $this->app->make(EnquiriesMapperInterface::class)->findOrFail((int) $third->getId());
        self::assertSame($kimId, (string) $moved->getCustomer()->getId());
        self::assertNotNull($this->app->make(CustomersMapperInterface::class)->find($samId));
        self::assertSame(2, $this->app->make(CustomersMapperInterface::class)->count());
    }

    #[Test]
    public function editingContactDetailsChangesThemOnEveryLeadOfThatCustomer(): void
    {
        $this->actAs(PortalType::Management, RoleType::Staff);
        $other = $this->createEnquiry('Sam Solar', 'sam@client.example', 'Boiler');

        $this->putJson("/api/management/leads/{$this->lead->getId()}", [...$this->details(), 'email' => 'new@client.example'])
            ->assertOk();

        $this->clearIdentityMap();
        $other = $this->app->make(EnquiriesMapperInterface::class)->findOrFail((int) $other->getId());
        self::assertSame('Kim Kitchen', $other->getCustomer()->getName());
        self::assertSame('new@client.example', $other->getCustomer()->getEmail());
        self::assertSame(1, $this->app->make(CustomersMapperInterface::class)->count());
    }

    #[Test]
    #[DataProvider('managementRoles')]
    public function managementDeletesALeadWithEverythingAttachedToIt(RoleType $role): void
    {
        $manager = $this->actAs(PortalType::Management, $role);
        $fitter = $this->createUser('fitter@sunny.example', PortalType::Installer, RoleType::Staff, business: $this->sunny);
        $this->app->make(LeadNotesMapperInterface::class)->insert(new LeadNote($this->lead, $this->sunny, $fitter, 'Called them'));
        $this->putJson("/api/management/leads/{$this->lead->getId()}/allocation", ['business_id' => null])->assertOk();
        $id = (int) $this->lead->getId();
        $customerId = (string) $this->lead->getCustomer()->getId();
        unset($manager);

        $this->deleteJson("/api/management/leads/{$id}")->assertNoContent();

        $this->clearIdentityMap();
        self::assertNull($this->app->make(EnquiriesMapperInterface::class)->find($id));
        self::assertNull($this->app->make(CustomersMapperInterface::class)->find($customerId));
        self::assertSame(0, $this->app->make(LeadNotesMapperInterface::class)->count());
        self::assertSame(0, $this->app->make(LeadStatusChangesMapperInterface::class)->count());
        $this->getJson("/api/management/leads/{$id}/history")->assertNotFound();
        $this->deleteJson("/api/management/leads/{$id}")->assertNotFound();
    }

    #[Test]
    public function unknownLeadsAreNotFound(): void
    {
        $this->actAs(PortalType::Management, RoleType::SuperAdmin);

        $this->putJson('/api/management/leads/999999', $this->details())->assertNotFound();
        $this->deleteJson('/api/management/leads/999999')->assertNotFound();
    }

    /**
     * @return array<string, array{RoleType, bool}>
     */
    public static function installers(): array
    {
        return [
            'installer admin' => [RoleType::Admin, true],
            'installer staff' => [RoleType::Staff, true],
            'installer staff without a business' => [RoleType::Staff, false],
        ];
    }

    #[Test]
    #[DataProvider('installers')]
    public function installersCantAddEditDeleteOrReassignLeads(RoleType $role, bool $withBusiness): void
    {
        $this->actAs(PortalType::Installer, $role, $withBusiness ? $this->sunny : null);
        $other = $this->createBusiness('Warm Homes', 'Boiler');
        $id = $this->lead->getId();

        // The Management routes refuse them...
        $this->postJson('/api/management/leads', $this->details())->assertForbidden();
        $this->putJson("/api/management/leads/{$id}", $this->details())->assertForbidden();
        $this->deleteJson("/api/management/leads/{$id}")->assertForbidden();
        $this->putJson("/api/management/leads/{$id}/allocation", ['business_id' => $other->getId()])->assertForbidden();
        $this->putJson("/api/management/leads/{$id}/allocation", ['business_id' => null])->assertForbidden();

        // ...and their own portal has no such routes.
        $this->postJson('/api/installer/leads', $this->details())->assertMethodNotAllowed();
        $this->putJson("/api/installer/leads/{$id}", $this->details())->assertNotFound();
        $this->deleteJson("/api/installer/leads/{$id}")->assertNotFound();
        $this->putJson("/api/installer/leads/{$id}/allocation", ['business_id' => null])->assertNotFound();

        if ($withBusiness) {
            $this->getJson('/api/installer/leads')->assertJsonPath('meta.canManageLeads', false)->assertJsonPath('meta.homeImprovements', []);
        }

        $this->clearIdentityMap();
        $lead = $this->app->make(EnquiriesMapperInterface::class)->findOrFail((int) $id);
        self::assertSame('Sam Solar', $lead->getCustomer()->getName());
        self::assertSame('Sunny Panels', $lead->getBusiness()?->getName());
        self::assertSame(1, $this->app->make(EnquiriesMapperInterface::class)->count());
    }

    #[Test]
    public function guestsAreAskedToSignIn(): void
    {
        $this->postJson('/api/management/leads', $this->details())->assertUnauthorized();
        $this->putJson("/api/management/leads/{$this->lead->getId()}", $this->details())->assertUnauthorized();
        $this->deleteJson("/api/management/leads/{$this->lead->getId()}")->assertUnauthorized();
    }

    /**
     * @return array<string, string|int|null>
     */
    private function details(): array
    {
        return [
            'name' => 'Kim Kitchen',
            'email' => 'Kim@Client.example',
            'phone' => '07700 900123',
            'address' => '2 Client Road',
            'postcode' => 'ki1 1tc',
            'homeImprovementId' => $this->homeImprovement('Kitchen')->getId(),
            'source' => ' phone ',
            'details' => 'New kitchen',
        ];
    }

    private function newest(): Enquiry
    {
        return $this->app->make(EnquiriesMapperInterface::class)->findNewestFirst(1)[0] ?? self::fail('No leads.');
    }

    private function actAs(PortalType $portal, RoleType $role, ?Business $business = null): User
    {
        $user = $this->createUser("{$role->slug()}@{$portal->slug()}.example", $portal, $role, business: $business);
        $this->actingAs(new AuthenticatedUser($user));

        return $user;
    }
}
