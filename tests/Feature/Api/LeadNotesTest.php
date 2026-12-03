<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\LeadNotesMapperInterface;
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
 * Notes on leads. The installer business a lead is allocated to adds them
 * (every role with a business); each business only ever sees its own
 * notes; Management reads them all but can't add any. Leads outside the
 * caller's scope are "not found".
 */
final class LeadNotesTest extends DoctrineTestCase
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
     * @return array<string, array{RoleType}>
     */
    public static function installerRoles(): array
    {
        return ['super admin' => [RoleType::SuperAdmin], 'admin' => [RoleType::Admin], 'staff' => [RoleType::Staff]];
    }

    #[Test]
    #[DataProvider('installerRoles')]
    public function installersAddNotesToTheirLeads(RoleType $role): void
    {
        $fitter = $this->installer('fitter@sunny.example', $this->sunny, $role);
        $this->named($fitter, 'Sid Sunny');
        $this->actAs($fitter);

        $this->postJson($this->url(), ['body' => "  Called them.\nVisiting Tuesday.  "])
            ->assertCreated()
            ->assertJsonPath('data.body', "Called them.\nVisiting Tuesday.")
            ->assertJsonPath('data.author', 'Sid Sunny')
            ->assertJsonPath('data.business.name', 'Sunny Panels');

        $this->getJson($this->url())
            ->assertOk()
            ->assertJsonPath('data.*.body', ["Called them.\nVisiting Tuesday."]);
    }

    #[Test]
    public function colleaguesSeeEachOthersNotesOldestFirst(): void
    {
        $this->actAs($this->installer('one@sunny.example', $this->sunny));
        $this->postJson($this->url(), ['body' => 'First'])->assertCreated();
        $this->actAs($this->installer('two@sunny.example', $this->sunny, RoleType::Admin));
        $this->postJson($this->url(), ['body' => 'Second'])->assertCreated();

        $this->getJson($this->url())
            ->assertJsonPath('data.*.body', ['First', 'Second'])
            // No profile name: shown by email.
            ->assertJsonPath('data.*.author', ['one@sunny.example', 'two@sunny.example']);
    }

    #[Test]
    public function aBusinessNeverSeesAnotherBusinesssNotes(): void
    {
        $this->actAs($this->installer('fitter@sunny.example', $this->sunny));
        $this->postJson($this->url(), ['body' => 'Sunny only'])->assertCreated();

        // The lead moves to Warm Homes: they see none of Sunny's notes.
        $this->assign($this->warm);
        $warmFitter = $this->installer('fitter@warm.example', $this->warm);
        $this->actAs($warmFitter);
        $this->getJson($this->url())->assertOk()->assertJsonCount(0, 'data');
        $this->postJson($this->url(), ['body' => 'Warm only'])->assertCreated();
        $this->getJson($this->url())->assertJsonPath('data.*.body', ['Warm only']);

        // Sunny no longer sees the lead, or its notes.
        $this->actAs($this->installer('other@sunny.example', $this->sunny));
        $this->getJson($this->url())->assertNotFound();
        $this->postJson($this->url(), ['body' => 'Again'])->assertNotFound();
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
    public function managementReadsEveryNoteButCantAddAny(RoleType $role): void
    {
        $this->actAs($this->installer('fitter@sunny.example', $this->sunny));
        $this->postJson($this->url(), ['body' => 'From Sunny'])->assertCreated();
        $this->assign($this->warm);
        $this->actAs($this->installer('fitter@warm.example', $this->warm));
        $this->postJson($this->url(), ['body' => 'From Warm'])->assertCreated();

        $this->actAs($this->createUser('manager@icaal.example', PortalType::Management, $role));
        $this->getJson($this->url('management'))
            ->assertOk()
            ->assertJsonPath('data.*.body', ['From Sunny', 'From Warm'])
            ->assertJsonPath('data.*.business.name', ['Sunny Panels', 'Warm Homes']);
        $this->getJson('/api/management/leads')->assertJsonPath('meta.canAddNotes', false);

        $this->postJson($this->url('management'), ['body' => 'Hello'])->assertForbidden();
        $this->postJson($this->url(), ['body' => 'Hello'])->assertForbidden();
        self::assertCount(2, $this->app->make(LeadNotesMapperInterface::class)->findForEnquiry($this->lead));
    }

    #[Test]
    public function installersWithoutABusinessCantSeeOrAddNotes(): void
    {
        $this->actAs($this->createUser('loner@example.com', PortalType::Installer, RoleType::Admin));

        $this->getJson($this->url())->assertNotFound();
        $this->postJson($this->url(), ['body' => 'Hello'])->assertForbidden();
        $this->getJson('/api/installer/leads')->assertJsonPath('meta.canAddNotes', false);
    }

    #[Test]
    public function leadsOutsideTheScopeAreNotFound(): void
    {
        $unassigned = $this->createEnquiry('Una Signed', 'una@client.example');
        $this->actAs($this->installer('fitter@sunny.example', $this->sunny));

        $this->getJson("/api/installer/leads/{$unassigned->getId()}/notes")->assertNotFound();
        $this->postJson("/api/installer/leads/{$unassigned->getId()}/notes", ['body' => 'Hi'])->assertNotFound();
        $this->getJson('/api/installer/leads/999999/notes')->assertNotFound();
        $this->postJson('/api/installer/leads/999999/notes', ['body' => 'Hi'])->assertNotFound();
        $this->getJson('/api/installer/leads')->assertJsonPath('meta.canAddNotes', true);
    }

    #[Test]
    public function aNoteNeedsTextAndHasALimit(): void
    {
        $this->actAs($this->installer('fitter@sunny.example', $this->sunny));

        $this->postJson($this->url(), ['body' => '   '])
            ->assertUnprocessable()
            ->assertJsonPath('errors.body.0', 'Write the note.');
        $this->postJson($this->url(), ['body' => str_repeat('a', 2001)])
            ->assertUnprocessable()
            ->assertJsonPath('errors.body.0', 'Notes can be up to 2000 characters.');
        $this->postJson($this->url(), ['body' => str_repeat('a', 2000)])->assertCreated();
    }

    #[Test]
    #[DataProvider('installerRoles')]
    public function authorsEditTheirOwnNotes(RoleType $role): void
    {
        $this->actAs($this->installer('fitter@sunny.example', $this->sunny, $role));
        $id = $this->postJson($this->url(), ['body' => 'Survey Tuesday'])->assertCreated()->json('data.id');
        $this->getJson($this->url())
            ->assertJsonPath('data.0.canManage', true)
            ->assertJsonPath('data.0.updatedAt', null);

        $this->putJson($this->noteUrl($id), ['body' => '  Survey moved to Wednesday  '])
            ->assertOk()
            ->assertJsonPath('data.body', 'Survey moved to Wednesday')
            ->assertJsonPath('data.canManage', true);

        $note = $this->getJson($this->url())->json('data.0');
        self::assertSame('Survey moved to Wednesday', $note['body']);
        self::assertNotNull($note['updatedAt']);
    }

    #[Test]
    #[DataProvider('installerRoles')]
    public function authorsDeleteTheirOwnNotes(RoleType $role): void
    {
        $this->actAs($this->installer('fitter@sunny.example', $this->sunny, $role));
        $keep = $this->postJson($this->url(), ['body' => 'Keep'])->json('data.id');
        $drop = $this->postJson($this->url(), ['body' => 'Drop'])->json('data.id');

        $this->deleteJson($this->noteUrl($drop))->assertNoContent();

        $this->getJson($this->url())->assertJsonPath('data.*.id', [$keep]);
        $this->deleteJson($this->noteUrl($drop))->assertNotFound();
    }

    #[Test]
    public function colleaguesCantEditOrDeleteEachOthersNotes(): void
    {
        $this->actAs($this->installer('author@sunny.example', $this->sunny));
        $id = $this->postJson($this->url(), ['body' => 'Mine'])->json('data.id');

        // Even the business's admin: a colleague's note is visible, not changeable.
        $this->actAs($this->installer('admin@sunny.example', $this->sunny, RoleType::Admin));
        $this->getJson($this->url())->assertJsonPath('data.0.canManage', false);
        $this->putJson($this->noteUrl($id), ['body' => 'Changed'])
            ->assertForbidden()
            ->assertJsonPath('message', 'You can only change your own notes.');
        $this->deleteJson($this->noteUrl($id))->assertForbidden();

        $this->getJson($this->url())->assertJsonPath('data.0.body', 'Mine');
    }

    #[Test]
    #[DataProvider('managementRoles')]
    public function managementCantEditOrDeleteNotes(RoleType $role): void
    {
        $this->actAs($this->installer('author@sunny.example', $this->sunny));
        $id = $this->postJson($this->url(), ['body' => 'Mine'])->json('data.id');

        $this->actAs($this->createUser('manager@icaal.example', PortalType::Management, $role));
        $this->getJson($this->url('management'))->assertJsonPath('data.0.canManage', false);
        $this->putJson($this->noteUrl($id, 'management'), ['body' => 'Changed'])->assertForbidden();
        $this->deleteJson($this->noteUrl($id, 'management'))->assertForbidden();
        $this->putJson($this->noteUrl($id), ['body' => 'Changed'])->assertForbidden();

        self::assertSame('Mine', $this->app->make(LeadNotesMapperInterface::class)->findForEnquiry($this->lead)[0]->getBody());
    }

    #[Test]
    public function notesOutsideTheScopeAreNotFound(): void
    {
        $author = $this->installer('author@sunny.example', $this->sunny);
        $this->actAs($author);
        $id = $this->postJson($this->url(), ['body' => 'Sunny note'])->json('data.id');

        // The same note through another lead's URL.
        $other = $this->createEnquiry('Other Client', 'other@client.example', 'Solar', $this->sunny);
        $this->putJson("/api/installer/leads/{$other->getId()}/notes/{$id}", ['body' => 'x'])->assertNotFound();
        $this->deleteJson("/api/installer/leads/{$other->getId()}/notes/{$id}")->assertNotFound();
        $this->putJson($this->noteUrl(999999), ['body' => 'x'])->assertNotFound();

        // Once the lead moves to Warm Homes, even the author can't reach it.
        $this->assign($this->warm);
        $this->actAs($author);
        $this->putJson($this->noteUrl($id), ['body' => 'x'])->assertNotFound();
        $this->deleteJson($this->noteUrl($id))->assertNotFound();

        // And Warm Homes can't see Sunny's note to change it.
        $this->actAs($this->installer('fitter@warm.example', $this->warm));
        $this->putJson($this->noteUrl($id), ['body' => 'x'])->assertNotFound();
        $this->deleteJson($this->noteUrl($id))->assertNotFound();

        self::assertSame('Sunny note', $this->app->make(LeadNotesMapperInterface::class)->findForEnquiry($this->lead)[0]->getBody());
    }

    #[Test]
    public function anEditNeedsTextAndHasALimit(): void
    {
        $this->actAs($this->installer('fitter@sunny.example', $this->sunny));
        $id = $this->postJson($this->url(), ['body' => 'First'])->json('data.id');

        $this->putJson($this->noteUrl($id), ['body' => ' '])
            ->assertUnprocessable()
            ->assertJsonPath('errors.body.0', 'Write the note.');
        $this->putJson($this->noteUrl($id), ['body' => str_repeat('a', 2001)])->assertUnprocessable();
    }

    #[Test]
    public function guestsCantEditOrDeleteNotes(): void
    {
        $this->putJson($this->noteUrl(1), ['body' => 'Hi'])->assertUnauthorized();
        $this->deleteJson($this->noteUrl(1))->assertUnauthorized();
    }

    #[Test]
    public function notesOfRemovedUsersStay(): void
    {
        $fitter = $this->installer('fitter@sunny.example', $this->sunny);
        $next = $this->installer('next@sunny.example', $this->sunny);
        $this->actAs($fitter);
        $this->postJson($this->url(), ['body' => 'Before I left'])->assertCreated();

        $this->clearIdentityMap();
        $users = $this->app->make(UsersMapperInterface::class);
        $users->delete($users->findOrFail((string) $fitter->getId()));

        $this->actAs($users->findOrFail((string) $next->getId()));
        $this->getJson($this->url())
            ->assertJsonPath('data.0.body', 'Before I left')
            ->assertJsonPath('data.0.author', 'A removed user');
    }

    #[Test]
    public function guestsCantSeeOrAddNotes(): void
    {
        $this->getJson($this->url())->assertUnauthorized();
        $this->postJson($this->url(), ['body' => 'Hi'])->assertUnauthorized();
    }

    private function installer(string $email, Business $business, RoleType $role = RoleType::Staff): User
    {
        return $this->createUser($email, PortalType::Installer, $role, business: $business);
    }

    private function assign(Business $business): void
    {
        $this->actAs($this->createUser('assigner-' . $business->getId() . '@icaal.example', PortalType::Management, RoleType::Staff));
        $this->putJson("/api/management/leads/{$this->lead->getId()}/allocation", ['business_id' => $business->getId()])->assertOk();
    }

    private function named(User $user, string $name): void
    {
        $profiles = $this->app->make(ProfilesMapperInterface::class);
        $profile = $profiles->findForUser($user) ?? self::fail('The user has no profile.');
        $profile->changeDetails($name, null);
        $profiles->update($profile);
    }

    private function url(string $portal = 'installer'): string
    {
        return "/api/{$portal}/leads/{$this->lead->getId()}/notes";
    }

    private function noteUrl(int $noteId, string $portal = 'installer'): string
    {
        return $this->url($portal) . "/{$noteId}";
    }

    private function actAs(User $user): void
    {
        $this->actingAs(new AuthenticatedUser($user));
    }
}
