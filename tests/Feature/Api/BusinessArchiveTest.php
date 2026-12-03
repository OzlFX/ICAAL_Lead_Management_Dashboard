<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\BusinessesMapperInterface;
use App\Contracts\Mappers\EnquiriesMapperInterface;
use App\Contracts\Mappers\LeadStatusChangesMapperInterface;
use App\Contracts\Mappers\ProfilesMapperInterface;
use App\Contracts\Mappers\UserPermissionsMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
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
 * "Delete" on the Installers page (DELETE /api/management/businesses/{id}):
 * the business is archived, its leads go back to Unallocated (recorded in
 * their history), and the accounts connected to it are archived. An account
 * that also has Management access only loses the business.
 */
final class BusinessArchiveTest extends DoctrineTestCase
{
    private Business $sunny;

    private Business $warm;

    private Enquiry $sunnyLead;

    private Enquiry $warmLead;

    private User $sunnyFitter;

    private User $sunnyAndIcaal;

    private User $warmFitter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sunny = $this->createBusiness('Sunny Panels', 'Solar');
        $this->warm = $this->createBusiness('Warm Homes', 'Boiler');
        $this->sunnyLead = $this->createEnquiry('Sam Solar', 'sam@client.example', 'Solar', $this->sunny);
        $this->warmLead = $this->createEnquiry('Bo Boiler', 'bo@client.example', 'Boiler', $this->warm);

        $this->sunnyFitter = $this->createUser('fitter@sunny.example', PortalType::Installer, RoleType::Staff, business: $this->sunny);
        $this->warmFitter = $this->createUser('fitter@warm.example', PortalType::Installer, RoleType::Staff, business: $this->warm);
        // Management first, so their profile mirrors the Management access.
        $this->sunnyAndIcaal = $this->createUser('both@icaal.example', PortalType::Management, RoleType::Staff);
        $this->grantPortal($this->sunnyAndIcaal, PortalType::Installer, RoleType::Admin, $this->sunny);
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
    public function deletingArchivesTheBusinessUnassignsItsLeadsAndArchivesItsAccounts(RoleType $role): void
    {
        $manager = $this->createUser('manager@icaal.example', PortalType::Management, $role);
        $this->actAs($manager);

        $this->deleteJson("/api/management/businesses/{$this->sunny->getId()}")
            ->assertOk()
            ->assertExactJson(['data' => ['unassignedLeads' => 1, 'archivedAccounts' => 1, 'removedAccess' => 1]]);

        $this->clearIdentityMap();

        // Archived, not deleted: the row stays for the leads' records.
        $stored = $this->app->make(BusinessesMapperInterface::class)->findOrFail((string) $this->sunny->getId());
        self::assertTrue($stored->isArchived());
        self::assertNotNull($stored->getArchivedAt());

        // Its lead is Unallocated again, and the history says who did it.
        $lead = $this->app->make(EnquiriesMapperInterface::class)->findOrFail((int) $this->sunnyLead->getId());
        self::assertNull($lead->getBusiness());
        self::assertSame(LeadStatusType::Unallocated, $lead->statusType());
        $history = $this->app->make(LeadStatusChangesMapperInterface::class)->findForEnquiry($lead);
        $last = end($history) ?: self::fail('No history recorded.');
        self::assertSame(LeadStatusType::Unallocated, $last->statusType());
        self::assertSame($manager->getId(), $last->getChangedBy()?->getId());

        // Its installer-only account is archived (can't sign in)...
        $users = $this->app->make(UsersMapperInterface::class);
        self::assertNull($users->findActive((string) $this->sunnyFitter->getId()));

        // ...and the account that also has Management access only loses Sunny.
        $both = $users->findActive((string) $this->sunnyAndIcaal->getId()) ?? self::fail('Should still be active.');
        $permissions = $this->app->make(UserPermissionsMapperInterface::class)->findForUser($both);
        self::assertSame([PortalType::Management], array_map(static fn ($p) => $p->portalType(), $permissions));
        self::assertNull($this->app->make(ProfilesMapperInterface::class)->findForUser($both)?->getBusiness());
    }

    #[Test]
    public function otherBusinessesAreUntouched(): void
    {
        $this->actAs($this->createUser('manager@icaal.example', PortalType::Management, RoleType::Admin));
        $this->deleteJson("/api/management/businesses/{$this->sunny->getId()}")->assertOk();

        $this->clearIdentityMap();
        $lead = $this->app->make(EnquiriesMapperInterface::class)->findOrFail((int) $this->warmLead->getId());
        self::assertSame('Warm Homes', $lead->getBusiness()?->getName());
        self::assertSame(LeadStatusType::Allocated, $lead->statusType());
        self::assertNotNull($this->app->make(UsersMapperInterface::class)->findActive((string) $this->warmFitter->getId()));
    }

    #[Test]
    public function anArchivedBusinessDisappearsEverywhere(): void
    {
        $this->actAs($this->createUser('manager@icaal.example', PortalType::Management, RoleType::SuperAdmin));
        $this->deleteJson("/api/management/businesses/{$this->sunny->getId()}")->assertOk();
        $id = $this->sunny->getId();

        // Not listed, can't be edited or deleted again.
        $this->getJson('/api/management/businesses')->assertJsonPath('data.*.businessName', ['Warm Homes']);
        $this->putJson("/api/management/businesses/{$id}", $this->details())->assertNotFound();
        $this->deleteJson("/api/management/businesses/{$id}")->assertNotFound();

        // Not offered when assigning a lead, and refused if asked for anyway.
        $this->getJson('/api/management/leads')->assertJsonPath('meta.businesses.*.name', ['Warm Homes']);
        $this->putJson("/api/management/leads/{$this->warmLead->getId()}/allocation", ['business_id' => $id])
            ->assertUnprocessable()
            ->assertJsonPath('errors.business_id.0', 'Choose a business from the list.');

        // Not offered on the Users page either.
        $this->getJson('/api/management/users')->assertJsonPath('meta.businesses.*.name', ['Warm Homes']);
    }

    #[Test]
    public function archivedAccountsCanNoLongerSignIn(): void
    {
        $this->actAs($this->createUser('manager@icaal.example', PortalType::Management, RoleType::Admin));
        $this->deleteJson("/api/management/businesses/{$this->sunny->getId()}")->assertOk();
        $this->app->make('auth')->forgetGuards();

        $this->postJson('/api/auth/login', ['email' => 'fitter@sunny.example', 'password' => self::PASSWORD])
            ->assertJsonPath('errors.email.0', 'These credentials do not match our records.');
    }

    #[Test]
    public function unknownBusinessesAreNotFound(): void
    {
        $this->actAs($this->createUser('manager@icaal.example', PortalType::Management, RoleType::Admin));

        $this->deleteJson('/api/management/businesses/00000000-0000-4000-8000-000000000000')->assertNotFound();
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
    public function nobodyElseCanDeleteABusiness(PortalType $portal, RoleType $role): void
    {
        $this->actAs($this->createUser('someone@example.com', $portal, $role, business: $portal === PortalType::Installer ? $this->sunny : null));

        $this->deleteJson("/api/management/businesses/{$this->sunny->getId()}")->assertForbidden();

        $this->clearIdentityMap();
        self::assertFalse($this->app->make(BusinessesMapperInterface::class)->findOrFail((string) $this->sunny->getId())->isArchived());
        self::assertNotNull($this->app->make(UsersMapperInterface::class)->findActive((string) $this->sunnyFitter->getId()));
    }

    #[Test]
    public function guestsCantDeleteABusiness(): void
    {
        $this->deleteJson("/api/management/businesses/{$this->sunny->getId()}")->assertUnauthorized();
    }

    /**
     * @return array<string, string|int|null>
     */
    private function details(): array
    {
        return [
            'businessName' => 'Renamed',
            'primaryContactName' => 'Jo Bloggs',
            'primaryContactEmail' => 'jo@example.com',
            'phone' => '01234 567890',
            'address' => '1 Road',
            'postcode' => 'ab1 2cd',
            'typeId' => $this->homeImprovement('Solar')->getId(),
        ];
    }

    private function actAs(User $user): void
    {
        $this->actingAs(new AuthenticatedUser($user));
    }
}
