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
 * Changing lead statuses, checked on the server:
 * - installers move a lead assigned to their business on to In Progress,
 *   Won or Lost (any other lead is "not found"; no business, no access);
 * - Management rejects any lead, and only Management can change a Rejected
 *   one (assigning it again brings it back).
 */
final class LeadStatusTest extends DoctrineTestCase
{
    private Business $sunny;

    private Business $warm;

    private Enquiry $lead;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sunny = $this->createBusiness('Sunny Panels', 'Solar');
        $this->warm = $this->createBusiness('Warm Homes', 'Boiler');
        $this->lead = $this->createEnquiry('Sam Client', 'sam@client.example', 'Solar', $this->sunny);
    }

    /**
     * @return array<string, array{RoleType, string, LeadStatusType}>
     */
    public static function rolesAndStatuses(): array
    {
        $cases = [];

        foreach (['super admin' => RoleType::SuperAdmin, 'admin' => RoleType::Admin, 'staff' => RoleType::Staff] as $name => $role) {
            foreach (LeadStatusType::choicesIn(PortalType::Installer) as $status) {
                $cases["{$name}: {$status->slug()}"] = [$role, $status->slug(), $status];
            }
        }

        return $cases;
    }

    #[Test]
    #[DataProvider('rolesAndStatuses')]
    public function installersMoveTheirLeadsOn(RoleType $role, string $slug, LeadStatusType $expected): void
    {
        $this->actAs($this->installer($role));

        $this->putJson($this->url(), ['status' => $slug])
            ->assertOk()
            ->assertJsonPath('data.status.slug', $slug)
            ->assertJsonPath('data.status.label', $expected->label())
            ->assertJsonPath('data.business.name', 'Sunny Panels');

        $this->clearIdentityMap();
        $stored = $this->storedLead();
        self::assertSame($expected, $stored->statusType());
        self::assertSame('Sunny Panels', $stored->getBusiness()?->getName());
    }

    #[Test]
    public function theStatusCanBeChangedAgain(): void
    {
        $this->actAs($this->installer());

        $this->putJson($this->url(), ['status' => 'won'])->assertOk();
        $this->putJson($this->url(), ['status' => 'in-progress'])->assertOk()->assertJsonPath('data.status.label', 'In Progress');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function statusesInstallersCantChoose(): array
    {
        return ['unallocated' => ['unallocated'], 'allocated' => ['allocated'], 'rejected' => ['rejected']];
    }

    #[Test]
    #[DataProvider('statusesInstallersCantChoose')]
    public function onlyInProgressWonAndLostCanBeChosen(string $slug): void
    {
        $this->actAs($this->installer());

        $this->putJson($this->url(), ['status' => $slug])
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'Choose In Progress, Won or Lost.');

        $this->clearIdentityMap();
        self::assertSame(LeadStatusType::Allocated, $this->storedLead()->statusType());
    }

    #[Test]
    public function theStatusMustBeGivenAndKnown(): void
    {
        $this->actAs($this->installer());

        $this->putJson($this->url(), [])->assertUnprocessable()->assertJsonPath('errors.status.0', 'Choose a status.');
        $this->putJson($this->url(), ['status' => 'finished'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'Choose a status from the list.');
    }

    #[Test]
    public function leadsOfAnotherBusinessUnassignedOrUnknownAreNotFound(): void
    {
        $warmLead = $this->createEnquiry('Bo Boiler', 'bo@client.example', 'Boiler', $this->warm);
        $unassigned = $this->createEnquiry('Una Signed', 'una@client.example', 'Solar');
        $this->actAs($this->installer());

        $this->putJson("/api/installer/leads/{$warmLead->getId()}/status", ['status' => 'won'])->assertNotFound();
        $this->putJson("/api/installer/leads/{$unassigned->getId()}/status", ['status' => 'won'])->assertNotFound();
        $this->putJson('/api/installer/leads/999999/status', ['status' => 'won'])->assertNotFound();

        $this->clearIdentityMap();
        $mapper = $this->app->make(EnquiriesMapperInterface::class);
        self::assertSame(LeadStatusType::Allocated, $mapper->findOrFail((int) $warmLead->getId())->statusType());
        self::assertSame(LeadStatusType::Unallocated, $mapper->findOrFail((int) $unassigned->getId())->statusType());
    }

    #[Test]
    public function installersWithoutABusinessCantUpdateStatuses(): void
    {
        $this->actAs($this->createUser('fitter@example.com', PortalType::Installer, RoleType::Admin));

        $this->putJson($this->url(), ['status' => 'won'])->assertForbidden();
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
    public function managementRejectsAnyLead(RoleType $role): void
    {
        $unassigned = $this->createEnquiry('Una Signed', 'una@client.example', 'Solar');
        $this->actAs($this->manager($role));

        $this->putJson($this->managementUrl($this->lead), ['status' => 'rejected'])
            ->assertOk()
            ->assertJsonPath('data.status.label', 'Rejected')
            ->assertJsonPath('data.business.name', 'Sunny Panels');
        $this->putJson($this->managementUrl($unassigned), ['status' => 'rejected'])
            ->assertOk()
            ->assertJsonPath('data.business', null);

        $this->clearIdentityMap();
        $stored = $this->storedLead();
        self::assertSame(LeadStatusType::Rejected, $stored->statusType());
        // The business keeps it, and sees it as Rejected.
        self::assertSame('Sunny Panels', $stored->getBusiness()?->getName());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function statusesManagementCantChoose(): array
    {
        return [
            'unallocated' => ['unallocated'],
            'allocated' => ['allocated'],
            'in progress' => ['in-progress'],
            'won' => ['won'],
            'lost' => ['lost'],
        ];
    }

    #[Test]
    #[DataProvider('statusesManagementCantChoose')]
    public function managementCanOnlyReject(string $slug): void
    {
        $this->actAs($this->manager());

        $this->putJson($this->managementUrl($this->lead), ['status' => $slug])
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'Choose Rejected.');

        $this->clearIdentityMap();
        self::assertSame(LeadStatusType::Allocated, $this->storedLead()->statusType());
    }

    #[Test]
    public function managementCantUseTheInstallerRouteOrRejectUnknownLeads(): void
    {
        $this->actAs($this->manager());

        $this->putJson($this->url(), ['status' => 'rejected'])->assertForbidden();
        $this->putJson('/api/management/leads/999999/status', ['status' => 'rejected'])->assertNotFound();
    }

    #[Test]
    public function installersCantRejectOrChangeARejectedLead(): void
    {
        $installer = $this->installer(RoleType::Admin);
        $this->actAs($installer);
        $this->putJson($this->url(), ['status' => 'rejected'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'Choose In Progress, Won or Lost.');

        $this->actAs($this->manager());
        $this->putJson($this->managementUrl($this->lead), ['status' => 'rejected'])->assertOk();

        $this->actAs($installer);
        $this->getJson('/api/installer/leads')->assertJsonPath('data.0.status.label', 'Rejected');
        $this->putJson($this->url(), ['status' => 'won'])
            ->assertForbidden()
            ->assertJsonPath('message', "This lead was rejected, so its status can't be changed.");

        $this->clearIdentityMap();
        self::assertSame(LeadStatusType::Rejected, $this->storedLead()->statusType());
    }

    #[Test]
    public function assigningARejectedLeadAgainBringsItBack(): void
    {
        $unassigned = $this->createEnquiry('Una Signed', 'una@client.example', 'Solar');
        $this->actAs($this->manager());
        $this->putJson($this->managementUrl($this->lead), ['status' => 'rejected'])->assertOk();
        $this->putJson($this->managementUrl($unassigned), ['status' => 'rejected'])->assertOk();

        // The same business (or "not assigned" again) still restores it.
        $this->putJson("/api/management/leads/{$this->lead->getId()}/allocation", ['business_id' => $this->sunny->getId()])
            ->assertOk()
            ->assertJsonPath('data.status.label', 'Allocated');
        $this->putJson("/api/management/leads/{$unassigned->getId()}/allocation", ['business_id' => null])
            ->assertOk()
            ->assertJsonPath('data.status.label', 'Unallocated');
    }

    #[Test]
    public function guestsCantUpdateStatuses(): void
    {
        $this->putJson($this->url(), ['status' => 'won'])->assertUnauthorized();
    }

    #[Test]
    public function theLeadsListSaysWhoMayUpdateStatusesAndToWhat(): void
    {
        $this->actAs($this->installer(RoleType::Staff));
        $this->getJson('/api/installer/leads')
            ->assertJsonPath('meta.canUpdateStatus', true)
            ->assertJsonPath('meta.statusChoices', [
                ['slug' => 'in-progress', 'label' => 'In Progress'],
                ['slug' => 'won', 'label' => 'Won'],
                ['slug' => 'lost', 'label' => 'Lost'],
            ])
            ->assertJsonPath('meta.lockedStatuses', ['rejected']);

        $this->actAs($this->manager(RoleType::Staff));
        $this->getJson('/api/management/leads')
            ->assertJsonPath('meta.canUpdateStatus', true)
            ->assertJsonPath('meta.statusChoices', [['slug' => 'rejected', 'label' => 'Rejected']])
            ->assertJsonPath('meta.lockedStatuses', []);

        $this->actAs($this->createUser('loner@example.com', PortalType::Installer, RoleType::Admin));
        $this->getJson('/api/installer/leads')
            ->assertJsonPath('meta.canUpdateStatus', false)
            ->assertJsonPath('meta.statusChoices', [])
            ->assertJsonPath('meta.lockedStatuses', []);
    }

    #[Test]
    public function reassigningKeepsTheStatusOnlyForTheSameBusiness(): void
    {
        $this->actAs($this->installer());
        $this->putJson($this->url(), ['status' => 'won'])->assertOk();

        $this->actAs($this->createUser('manager@example.com', PortalType::Management, RoleType::Admin));
        $allocation = "/api/management/leads/{$this->lead->getId()}/allocation";

        // Saving the business it already has changes nothing.
        $this->putJson($allocation, ['business_id' => $this->sunny->getId()])->assertOk()->assertJsonPath('data.status.label', 'Won');
        // Giving it to another business starts it again.
        $this->putJson($allocation, ['business_id' => $this->warm->getId()])->assertOk()->assertJsonPath('data.status.label', 'Allocated');
    }

    private function installer(RoleType $role = RoleType::Staff): User
    {
        return $this->createUser('fitter@sunny.example', PortalType::Installer, $role, business: $this->sunny);
    }

    private function manager(RoleType $role = RoleType::Admin): User
    {
        return $this->createUser('manager@example.com', PortalType::Management, $role);
    }

    private function managementUrl(Enquiry $enquiry): string
    {
        return "/api/management/leads/{$enquiry->getId()}/status";
    }

    private function storedLead(): Enquiry
    {
        return $this->app->make(EnquiriesMapperInterface::class)->findOrFail((int) $this->lead->getId());
    }

    private function url(): string
    {
        return "/api/installer/leads/{$this->lead->getId()}/status";
    }

    private function actAs(User $user): void
    {
        $this->actingAs(new AuthenticatedUser($user));
    }
}
