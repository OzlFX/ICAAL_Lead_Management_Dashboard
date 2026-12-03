<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\ProfilesMapperInterface;
use App\Entities\Business;
use App\Entities\User;
use App\Enums\PortalType;
use App\Enums\RoleType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * The Users page's profile popup: each listed user comes with their profile
 * (name, phone, picture), and their picture is served by
 * GET /api/{portal}/users/{id}/avatar only to managers who may see them.
 */
final class UserProfilesTest extends DoctrineTestCase
{
    private Business $sunny;

    private Business $warm;

    private User $sunnyFitter;

    private User $warmFitter;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->sunny = $this->createBusiness('Sunny Panels', 'Solar');
        $this->warm = $this->createBusiness('Warm Homes', 'Boiler');
        $this->sunnyFitter = $this->createUser('fitter@sunny.example', PortalType::Installer, RoleType::Staff, business: $this->sunny);
        $this->warmFitter = $this->createUser('fitter@warm.example', PortalType::Installer, RoleType::Staff, business: $this->warm);

        $this->giveProfile($this->sunnyFitter, 'Sid Sunny', '07700 900111');
        $this->givePicture($this->sunnyFitter);
        $this->givePicture($this->warmFitter);
    }

    #[Test]
    public function eachListedUserComesWithTheirProfile(): void
    {
        $this->actAs($this->installerAdmin());

        $sid = $this->row('installer', 'fitter@sunny.example');

        self::assertSame('Sid Sunny', $sid['profile']['name']);
        self::assertSame('07700 900111', $sid['profile']['phone']);
        self::assertMatchesRegularExpression(
            "#^/api/installer/users/{$this->sunnyFitter->getId()}/avatar\\?v=[0-9a-f]{12}$#",
            (string) $sid['profile']['avatarUrl'],
        );
    }

    #[Test]
    public function usersWithoutAProfileNameOrPictureGetNulls(): void
    {
        $plain = $this->createUser('plain@sunny.example', PortalType::Installer, RoleType::Staff, business: $this->sunny);
        $this->actAs($this->installerAdmin());

        self::assertSame(
            ['name' => null, 'phone' => null, 'avatarUrl' => null],
            $this->row('installer', 'plain@sunny.example')['profile'],
        );
        $this->get("/api/installer/users/{$plain->getId()}/avatar")->assertNotFound();
    }

    #[Test]
    public function managersGetThePicturesOfUsersTheyMaySee(): void
    {
        $this->actAs($this->installerAdmin());

        $this->get("/api/installer/users/{$this->sunnyFitter->getId()}/avatar")
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // A Management Super Admin sees every installer.
        $this->actAs($this->createUser('boss@icaal.example', PortalType::Management, RoleType::SuperAdmin));
        $this->get("/api/management/users/{$this->warmFitter->getId()}/avatar")->assertOk();

        // A Management Admin only manages Management users, so not installers.
        $this->actAs($this->createUser('manager@icaal.example', PortalType::Management, RoleType::Admin));
        $this->get("/api/management/users/{$this->warmFitter->getId()}/avatar")->assertNotFound();
    }

    #[Test]
    public function picturesOutsideTheScopeAreNotFound(): void
    {
        // Another business's user.
        $this->actAs($this->installerAdmin());
        $this->get("/api/installer/users/{$this->warmFitter->getId()}/avatar")->assertNotFound();
        $this->get('/api/installer/users/00000000-0000-4000-8000-000000000000/avatar')->assertNotFound();

        // A Super Admin is never on the Users page, so neither is their picture.
        $super = $this->createUser('super@icaal.example', PortalType::Management, RoleType::SuperAdmin);
        $this->givePicture($super);
        $this->actAs($this->createUser('manager@icaal.example', PortalType::Management, RoleType::Admin));
        $this->get("/api/management/users/{$super->getId()}/avatar")->assertNotFound();
    }

    #[Test]
    public function removedUsersPicturesAreNotFound(): void
    {
        $admin = $this->installerAdmin();
        $this->actAs($admin);
        $this->deleteJson("/api/installer/users/{$this->sunnyFitter->getId()}")->assertNoContent();

        $this->get("/api/installer/users/{$this->sunnyFitter->getId()}/avatar")->assertNotFound();
    }

    #[Test]
    public function rolesThatCantManageUsersGetNoPictures(): void
    {
        $this->actAs($this->createUser('staff@sunny.example', PortalType::Installer, RoleType::Staff, business: $this->sunny));
        $this->get("/api/installer/users/{$this->sunnyFitter->getId()}/avatar")->assertForbidden();

        $this->actAs($this->createUser('staff@icaal.example', PortalType::Management, RoleType::Staff));
        $this->get("/api/management/users/{$this->sunnyFitter->getId()}/avatar")->assertForbidden();
    }

    #[Test]
    public function guestsGetNoPictures(): void
    {
        // setUp signed in to upload the pictures; be a guest again.
        $this->app->make('auth')->forgetGuards();

        $this->getJson("/api/management/users/{$this->sunnyFitter->getId()}/avatar")->assertUnauthorized();
    }

    private function installerAdmin(): User
    {
        return $this->createUser('admin@sunny.example', PortalType::Installer, RoleType::Admin, business: $this->sunny);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(string $portal, string $email): array
    {
        foreach ($this->getJson("/api/{$portal}/users")->assertOk()->json('data') as $row) {
            if ($row['email'] === $email) {
                return $row;
            }
        }

        self::fail("{$email} isn't listed.");
    }

    private function giveProfile(User $user, string $name, string $phone): void
    {
        $profiles = $this->app->make(ProfilesMapperInterface::class);
        $profile = $profiles->findForUser($user) ?? self::fail('The user has no profile.');
        $profile->changeDetails($name, $phone);
        $profiles->update($profile);
    }

    /**
     * Uploads a picture as $user, through the real profile endpoint.
     */
    private function givePicture(User $user): void
    {
        $this->actAs($user);
        $this->post('/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('me.png', 32, 32)], ['Accept' => 'application/json'])
            ->assertOk();
    }

    private function actAs(User $user): void
    {
        $this->actingAs(new AuthenticatedUser($user));
    }
}
