<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\LeadEmailsMapperInterface;
use App\Contracts\Mappers\ProfilesMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\Business;
use App\Entities\Enquiry;
use App\Entities\User;
use App\Enums\PortalType;
use App\Enums\RoleType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * The record of emails sent to leads' customers, and the installer
 * dashboard's Sent Emails card (GET /api/installer/business/emails). Every
 * email sent from the Leads page is recorded; each business only ever sees
 * the ones it sent.
 */
final class SentEmailsTest extends DoctrineTestCase
{
    private const string URL = '/api/installer/business/emails';

    private Business $sunny;

    private Business $warm;

    private Enquiry $lead;

    private User $sunnyFitter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sunny = $this->createBusiness('Sunny Panels', 'Solar');
        $this->warm = $this->createBusiness('Warm Homes', 'Boiler');
        $this->lead = $this->createEnquiry('Sam Client', 'sam@client.example', 'Solar', $this->sunny);
        $this->sunnyFitter = $this->createUser('fitter@sunny.example', PortalType::Installer, RoleType::Staff, business: $this->sunny);

        $profiles = $this->app->make(ProfilesMapperInterface::class);
        $profile = $profiles->findForUser($this->sunnyFitter) ?? self::fail('No profile.');
        $profile->changeDetails('Sid Sunny', null);
        $profiles->update($profile);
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
    public function everyoneInTheBusinessSeesWhatItSent(RoleType $role): void
    {
        $this->send($this->sunnyFitter, 'installer', "Hi Sam,\nWe can fit panels next week.");

        $this->actAs($this->createUser('colleague@sunny.example', PortalType::Installer, $role, business: $this->sunny));
        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.leadId', $this->lead->getId())
            ->assertJsonPath('data.0.to', ['email' => 'sam@client.example', 'name' => 'Sam Client'])
            ->assertJsonPath('data.0.from', ['email' => 'pat@sunnypanels.example', 'name' => 'Sunny Panels'])
            ->assertJsonPath('data.0.subject', 'Your Solar enquiry')
            ->assertJsonPath('data.0.message', "Hi Sam,\nWe can fit panels next week.")
            ->assertJsonPath('data.0.sentBy', 'Sid Sunny');
    }

    #[Test]
    public function newestFirstAndTheLimitShortensTheList(): void
    {
        foreach (range(1, 12) as $n) {
            $this->send($this->sunnyFitter, 'installer', "Message {$n}");
        }

        $this->actAs($this->sunnyFitter);
        self::assertCount(12, $this->getJson(self::URL)->json('data'));

        $newest = $this->getJson(self::URL . '?limit=10')->assertOk()->json('data.*.message');
        self::assertCount(10, $newest);
        self::assertSame(['Message 12', 'Message 11'], array_slice($newest, 0, 2));
    }

    #[Test]
    public function aBusinessNeverSeesAnotherBusinesssEmails(): void
    {
        $this->send($this->sunnyFitter, 'installer', 'From Sunny');

        // The lead moves to Warm Homes, who email the customer too.
        $this->assign($this->warm);
        $warmFitter = $this->createUser('fitter@warm.example', PortalType::Installer, RoleType::Admin, business: $this->warm);
        $this->send($warmFitter, 'installer', 'From Warm');

        $this->actAs($warmFitter);
        $this->getJson(self::URL)->assertJsonPath('data.*.message', ['From Warm']);

        // Sunny keeps its own record, even though the lead isn't theirs any more.
        $this->actAs($this->sunnyFitter);
        $this->getJson(self::URL)->assertJsonPath('data.*.message', ['From Sunny']);
    }

    #[Test]
    public function managementEmailsAreRecordedButBelongToNoBusiness(): void
    {
        $manager = $this->createUser('manager@icaal.example', PortalType::Management, RoleType::Staff);
        $this->send($manager, 'management', 'From ICAAL');

        $records = $this->app->make(LeadEmailsMapperInterface::class)->findAll();
        self::assertCount(1, $records);
        self::assertNull($records[0]->getBusiness());
        self::assertSame('manager@icaal.example', $records[0]->getFromAddress());

        $this->actAs($this->sunnyFitter);
        $this->getJson(self::URL)->assertJsonCount(0, 'data');
    }

    #[Test]
    public function aFailedSendIsNotRecorded(): void
    {
        $this->actAs($this->sunnyFitter);
        $this->postJson("/api/installer/leads/{$this->lead->getId()}/email", ['message' => ''])->assertUnprocessable();
        $this->postJson('/api/installer/leads/999999/email', ['message' => 'Hello'])->assertNotFound();

        self::assertSame(0, $this->app->make(LeadEmailsMapperInterface::class)->count());
    }

    #[Test]
    public function emailsOfRemovedUsersStay(): void
    {
        $this->send($this->sunnyFitter, 'installer', 'Before I left');
        $colleague = $this->createUser('colleague@sunny.example', PortalType::Installer, RoleType::Staff, business: $this->sunny);

        $this->clearIdentityMap();
        $users = $this->app->make(UsersMapperInterface::class);
        $users->delete($users->findOrFail((string) $this->sunnyFitter->getId()));

        $this->actAs($users->findOrFail((string) $colleague->getId()));
        $this->getJson(self::URL)->assertJsonPath('data.0.sentBy', 'A removed user');
    }

    /**
     * @return array<string, array{PortalType, RoleType}>
     */
    public static function withoutABusiness(): array
    {
        return [
            'installer admin without a business' => [PortalType::Installer, RoleType::Admin],
            'installer staff without a business' => [PortalType::Installer, RoleType::Staff],
            'management admin' => [PortalType::Management, RoleType::Admin],
        ];
    }

    #[Test]
    #[DataProvider('withoutABusiness')]
    public function nobodyElseSeesAnyEmails(PortalType $portal, RoleType $role): void
    {
        $this->send($this->sunnyFitter, 'installer', 'From Sunny');

        $this->actAs($this->createUser('someone@example.com', $portal, $role));
        $this->getJson(self::URL)->assertForbidden();
    }

    #[Test]
    public function guestsSeeNothing(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
    }

    private function send(User $user, string $portal, string $message): void
    {
        $this->actAs($user);
        $this->postJson("/api/{$portal}/leads/{$this->lead->getId()}/email", ['message' => $message])->assertOk();
    }

    private function assign(Business $business): void
    {
        $this->actAs($this->createUser('assigner@icaal.example', PortalType::Management, RoleType::Staff));
        $this->putJson("/api/management/leads/{$this->lead->getId()}/allocation", ['business_id' => $business->getId()])->assertOk();
    }

    private function actAs(User $user): void
    {
        $this->actingAs(new AuthenticatedUser($user));
    }
}
