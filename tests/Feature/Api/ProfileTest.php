<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * The signed-in user's own profile. Every URL acts on the signed-in user,
 * so one user's details and picture are never reachable by another.
 */
final class ProfileTest extends DoctrineTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    #[Test]
    public function usersUpdateTheirNameAndPhoneButNotTheirEmail(): void
    {
        $user = $this->createUser('me@example.com');
        $this->actAs($user);

        $this->putJson('/api/profile', ['name' => '  Ada King ', 'phone' => '07700 900123', 'email' => 'new@example.com'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Ada King')
            ->assertJsonPath('data.phone', '07700 900123')
            ->assertJsonPath('data.email', 'me@example.com');

        $this->getJson('/api/auth/session')
            ->assertJsonPath('data.user.name', 'Ada King')
            ->assertJsonPath('data.user.phone', '07700 900123');

        $this->putJson('/api/profile', ['name' => '', 'phone' => null])
            ->assertOk()
            ->assertJsonPath('data.name', null)
            ->assertJsonPath('data.phone', null);
    }

    #[Test]
    public function aBadPhoneNumberIsRejected(): void
    {
        $this->actAs($this->createUser());

        $this->putJson('/api/profile', ['phone' => 'call me'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone']);
    }

    #[Test]
    public function usersUploadSeeAndRemoveTheirOwnPicture(): void
    {
        $user = $this->createUser('me@example.com');
        $this->actAs($user);

        $url = $this->post('/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('me.png', 64, 64)], ['Accept' => 'application/json'])
            ->assertOk()
            ->json('data.avatarUrl');

        self::assertMatchesRegularExpression('#^/api/profile/avatar\?v=[0-9a-f]{12}$#', $url);

        $path = (string) $this->users()->findOrFail((string) $user->getId())->getAvatarPath();
        Storage::disk('local')->assertExists($path);

        $this->get('/api/profile/avatar')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // A new picture replaces (and deletes) the old one.
        $this->post('/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('me-again.png')], ['Accept' => 'application/json'])
            ->assertOk();
        Storage::disk('local')->assertMissing($path);

        $this->deleteJson('/api/profile/avatar')->assertOk()->assertJsonPath('data.avatarUrl', null);
        $this->getJson('/api/profile/avatar')->assertNotFound();
        self::assertSame([], Storage::disk('local')->allFiles('avatars'));
    }

    #[Test]
    public function aPictureIsOnlyEverServedToItsOwner(): void
    {
        $owner = $this->createUser('owner@example.com');
        $this->actAs($owner);
        $this->post('/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('me.png')], ['Accept' => 'application/json'])
            ->assertOk();

        // Another user asking for "the" avatar only ever gets their own (none).
        $this->actAs($this->createUser('someone-else@example.com'));
        $this->getJson('/api/profile/avatar')->assertNotFound();

        // And there is no public URL to the file.
        $path = (string) $this->users()->findOrFail((string) $owner->getId())->getAvatarPath();
        $this->get('/' . $path)->assertOk()->assertDontSee('PNG', false);
    }

    #[Test]
    public function onlySmallJpgPngOrWebpPicturesAreAccepted(): void
    {
        $this->actAs($this->createUser());

        $this->post('/api/profile/avatar', ['avatar' => UploadedFile::fake()->create('me.svg', 5, 'image/svg+xml')], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['avatar']);

        $this->post('/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('big.png')->size(3000)], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.avatar.0', 'The picture must be 2 MB or smaller.');

        // A text file named .png: rejected from its contents, not its name.
        $path = tempnam(sys_get_temp_dir(), 'avatar');
        file_put_contents($path, '<script>alert(1)</script>');
        $this->post('/api/profile/avatar', ['avatar' => new UploadedFile($path, 'fake.png', 'image/png', null, true)], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['avatar']);

        self::assertSame([], Storage::disk('local')->allFiles());
    }

    #[Test]
    public function guestsHaveNoProfile(): void
    {
        $this->putJson('/api/profile', ['name' => 'x'])->assertUnauthorized();
        $this->getJson('/api/profile/avatar')->assertUnauthorized();
    }

    private function actAs(User $user): void
    {
        $this->actingAs(new AuthenticatedUser($user));
    }

    private function users(): UsersMapperInterface
    {
        return $this->app->make(UsersMapperInterface::class);
    }
}
