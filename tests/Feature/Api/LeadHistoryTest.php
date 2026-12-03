<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\EnquiriesMapperInterface;
use App\Contracts\Mappers\LeadStatusChangesMapperInterface;
use App\Contracts\Mappers\ProfilesMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\Business;
use App\Entities\Enquiry;
use App\Entities\User;
use App\Enums\PortalType;
use App\Enums\RoleType;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * A lead's status history (details popup). Every status a lead is given is
 * recorded with who set it. Management sees all of it; installers only the
 * rows from while the lead was theirs, with Management's people shown as
 * "ICAAL". Leads outside the caller's scope are "not found".
 */
final class LeadHistoryTest extends DoctrineTestCase
{
    private Business $sunny;

    private Business $warm;

    private User $manager;

    private User $sunnyFitter;

    private User $warmFitter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sunny = $this->createBusiness('Sunny Panels', 'Solar');
        $this->warm = $this->createBusiness('Warm Homes', 'Boiler');
        $this->manager = $this->createUser('manager@icaal.example', PortalType::Management, RoleType::Staff);
        $this->named($this->manager, 'Morgan Manager');
        $this->sunnyFitter = $this->createUser('fitter@sunny.example', PortalType::Installer, RoleType::Staff, business: $this->sunny);
        $this->named($this->sunnyFitter, 'Sid Sunny');
        // No profile name: shown by email.
        $this->warmFitter = $this->createUser('fitter@warm.example', PortalType::Installer, RoleType::Admin, business: $this->warm);
    }

    #[Test]
    public function aNewEnquiryStartsItsHistoryFromTheForm(): void
    {
        $lead = $this->submitEnquiry();
        $this->actAs($this->manager);

        $this->getJson($this->url('management', $lead))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', ['slug' => 'unallocated', 'label' => 'Unallocated'])
            ->assertJsonPath('data.0.business', null)
            ->assertJsonPath('data.0.changedBy', 'Enquiry form');
    }

    #[Test]
    public function managementSeesEveryChangeAndWhoMadeIt(): void
    {
        $lead = $this->submitEnquiry();
        $this->allocate($lead, $this->sunny);
        $this->setStatus('installer', $this->sunnyFitter, $lead, 'in-progress');
        $this->allocate($lead, $this->warm);
        $this->setStatus('installer', $this->warmFitter, $lead, 'won');
        $this->setStatus('management', $this->manager, $lead, 'rejected');

        $this->actAs($this->manager);
        $history = $this->getJson($this->url('management', $lead))->assertOk()->json('data');

        self::assertSame(
            [
                ['unallocated', null, 'Enquiry form'],
                ['allocated', 'Sunny Panels', 'Morgan Manager'],
                ['in-progress', 'Sunny Panels', 'Sid Sunny'],
                ['allocated', 'Warm Homes', 'Morgan Manager'],
                ['won', 'Warm Homes', 'fitter@warm.example'],
                ['rejected', 'Warm Homes', 'Morgan Manager'],
            ],
            array_map(static fn (array $row): array => [$row['status']['slug'], $row['business']['name'] ?? null, $row['changedBy']], $history),
        );
    }

    #[Test]
    public function installersOnlySeeTheTimeTheLeadWasTheirs(): void
    {
        $lead = $this->submitEnquiry();
        $this->allocate($lead, $this->sunny);
        $this->setStatus('installer', $this->sunnyFitter, $lead, 'lost');
        $this->allocate($lead, $this->warm);
        $this->setStatus('installer', $this->warmFitter, $lead, 'in-progress');

        // Warm Homes never sees Sunny Panels' time with the lead, or the enquiry form.
        $this->actAs($this->warmFitter);
        self::assertSame(
            [['allocated', 'ICAAL'], ['in-progress', 'fitter@warm.example']],
            $this->summary($this->getJson($this->url('installer', $lead))->assertOk()->json('data')),
        );

        // Sunny Panels no longer sees the lead at all.
        $this->actAs($this->sunnyFitter);
        $this->getJson($this->url('installer', $lead))->assertNotFound();

        // Given back to Sunny Panels: they see both of their own stretches.
        $this->allocate($lead, $this->sunny);
        $this->actAs($this->sunnyFitter);
        self::assertSame(
            [['allocated', 'ICAAL'], ['lost', 'Sid Sunny'], ['allocated', 'ICAAL']],
            $this->summary($this->getJson($this->url('installer', $lead))->json('data')),
        );
    }

    #[Test]
    public function changesThatChangeNothingAreNotRecorded(): void
    {
        $lead = $this->submitEnquiry();
        $this->allocate($lead, $this->sunny);
        $this->allocate($lead, $this->sunny);

        self::assertCount(2, $this->app->make(LeadStatusChangesMapperInterface::class)->findForEnquiry($lead));
    }

    #[Test]
    public function leadsOutsideTheScopeAreNotFound(): void
    {
        $lead = $this->submitEnquiry();
        $this->allocate($lead, $this->sunny);

        $this->actAs($this->warmFitter);
        $this->getJson($this->url('installer', $lead))->assertNotFound();
        $this->getJson('/api/installer/leads/999999/history')->assertNotFound();

        $this->actAs($this->createUser('loner@example.com', PortalType::Installer, RoleType::Staff));
        $this->getJson($this->url('installer', $lead))->assertNotFound();

        $this->actAs($this->manager);
        $this->getJson('/api/management/leads/999999/history')->assertNotFound();
        // Management has no installer access, so the installer route is refused.
        $this->getJson($this->url('installer', $lead))->assertForbidden();
    }

    #[Test]
    public function removedUsersAreShownAsSuch(): void
    {
        $lead = $this->submitEnquiry();
        $this->allocate($lead, $this->sunny);
        $this->setStatus('installer', $this->sunnyFitter, $lead, 'won');

        $this->clearIdentityMap();
        $users = $this->app->make(UsersMapperInterface::class);
        $users->delete($users->findOrFail((string) $this->sunnyFitter->getId()));

        $this->actAs($this->manager);
        self::assertSame(
            'A removed user',
            $this->getJson($this->url('management', $lead))->json('data.2.changedBy'),
        );
    }

    #[Test]
    public function guestsCantSeeHistory(): void
    {
        $lead = $this->submitEnquiry();

        $this->getJson($this->url('management', $lead))->assertUnauthorized();
    }

    private function submitEnquiry(): Enquiry
    {
        $this->postJson('/api/enquiries', [
            'name' => 'Sam Client',
            'email' => 'sam@client.example',
            'phone' => '07700 900123',
            'address' => '1 Client Road',
            'postcode' => 'CL1 1NT',
            'homeImprovementId' => $this->homeImprovement('Solar')->getId(),
            'details' => 'Panels please',
        ])->assertCreated();

        return $this->app->make(EnquiriesMapperInterface::class)->findNewestFirst(1)[0];
    }

    private function allocate(Enquiry $lead, Business $business): void
    {
        $this->actAs($this->manager);
        $this->putJson("/api/management/leads/{$lead->getId()}/allocation", ['business_id' => $business->getId()])->assertOk();
    }

    private function setStatus(string $portal, User $user, Enquiry $lead, string $status): void
    {
        $this->actAs($user);
        $this->putJson("/api/{$portal}/leads/{$lead->getId()}/status", ['status' => $status])->assertOk();
    }

    /**
     * @param list<array{status: array{slug: string}, changedBy: string}> $history
     *
     * @return list<array{string, string}>
     */
    private function summary(array $history): array
    {
        return array_map(static fn (array $row): array => [$row['status']['slug'], $row['changedBy']], $history);
    }

    private function named(User $user, string $name): void
    {
        $profiles = $this->app->make(ProfilesMapperInterface::class);
        $profile = $profiles->findForUser($user) ?? self::fail('The user has no profile.');
        $profile->changeDetails($name, null);
        $profiles->update($profile);
    }

    private function url(string $portal, Enquiry $lead): string
    {
        return "/api/{$portal}/leads/{$lead->getId()}/history";
    }

    private function actAs(User $user): void
    {
        $this->actingAs(new AuthenticatedUser($user));
    }
}
