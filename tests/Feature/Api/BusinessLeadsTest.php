<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Entities\Business;
use App\Entities\User;
use App\Enums\PortalType;
use App\Enums\RoleType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * A business's leads in its details popup on the Installers page
 * (GET /api/management/businesses/{id}/leads), behind
 * "portal.can:management,manage-businesses": Management Super Admins and
 * Admins only. Also the Management dashboard's Installers card
 * (GET /api/management/businesses?limit=).
 */
final class BusinessLeadsTest extends DoctrineTestCase
{
    private Business $sunny;

    private Business $warm;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sunny = $this->createBusiness('Sunny Panels', 'Solar');
        $this->warm = $this->createBusiness('Warm Homes', 'Boiler');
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
    public function managersSeeOnlyTheLeadsAssignedToThatBusiness(RoleType $role): void
    {
        $first = $this->createEnquiry('Sam Solar', 'sam@client.example', 'Solar', $this->sunny, 'Panels please');
        $second = $this->createEnquiry('Pat Panels', 'pat@client.example', 'Solar', $this->sunny);
        $this->createEnquiry('Wendy Warm', 'wendy@client.example', 'Boiler', $this->warm);
        $this->createEnquiry('Una Unassigned', 'una@client.example', 'Kitchen');
        $this->actAs($this->createUser('manager@icaal.example', PortalType::Management, $role));

        $response = $this->getJson("/api/management/businesses/{$this->sunny->getId()}/leads")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        // Newest first, with the customer's and the lead's details.
        self::assertEqualsCanonicalizing([$first->getId(), $second->getId()], $response->json('data.*.id'));
        $sam = collect($response->json('data'))->firstWhere('id', $first->getId());
        self::assertSame('Sam Solar', $sam['customer']['name']);
        self::assertSame('sam@client.example', $sam['customer']['email']);
        self::assertSame('Solar', $sam['homeImprovement']['name']);
        self::assertSame('Panels please', $sam['details']);
        self::assertSame('allocated', $sam['status']['slug']);

        $this->getJson("/api/management/businesses/{$this->warm->getId()}/leads")
            ->assertOk()
            ->assertJsonPath('data.*.customer.name', ['Wendy Warm']);
    }

    #[Test]
    public function aBusinessWithNoLeadsHasAnEmptyList(): void
    {
        $this->actAs($this->createUser('manager@icaal.example', PortalType::Management, RoleType::Admin));

        $this->getJson("/api/management/businesses/{$this->sunny->getId()}/leads")->assertOk()->assertJsonCount(0, 'data');
    }

    #[Test]
    public function unknownAndArchivedBusinessesAreNotFound(): void
    {
        $this->actAs($this->createUser('manager@icaal.example', PortalType::Management, RoleType::SuperAdmin));
        $this->createEnquiry('Sam Solar', 'sam@client.example', 'Solar', $this->sunny);
        $this->deleteJson("/api/management/businesses/{$this->sunny->getId()}")->assertOk();

        $this->getJson("/api/management/businesses/{$this->sunny->getId()}/leads")->assertNotFound();
        $this->getJson('/api/management/businesses/00000000-0000-4000-8000-000000000000/leads')->assertNotFound();
    }

    /**
     * @return array<string, array{PortalType, RoleType, bool}>
     */
    public static function refused(): array
    {
        return [
            'management staff' => [PortalType::Management, RoleType::Staff, false],
            'installer admin' => [PortalType::Installer, RoleType::Admin, true],
            'installer staff' => [PortalType::Installer, RoleType::Staff, true],
        ];
    }

    #[Test]
    #[DataProvider('refused')]
    public function othersAreRefused(PortalType $portal, RoleType $role, bool $withBusiness): void
    {
        $this->createEnquiry('Sam Solar', 'sam@client.example', 'Solar', $this->sunny);
        $this->actAs($this->createUser('user@example.test', $portal, $role, business: $withBusiness ? $this->sunny : null));

        // Even their own business's id.
        $this->getJson("/api/management/businesses/{$this->sunny->getId()}/leads")->assertForbidden();
        $this->getJson('/api/management/businesses?limit=10')->assertForbidden();
    }

    #[Test]
    public function guestsAreAskedToSignIn(): void
    {
        $this->getJson("/api/management/businesses/{$this->sunny->getId()}/leads")->assertUnauthorized();
    }

    #[Test]
    public function theInstallersCardGetsTheFirstBusinessesByName(): void
    {
        $this->createBusiness('Able Kitchens', 'Kitchen');
        $this->actAs($this->createUser('manager@icaal.example', PortalType::Management, RoleType::Admin));

        $this->getJson('/api/management/businesses?limit=2')
            ->assertOk()
            ->assertJsonPath('data.*.businessName', ['Able Kitchens', 'Sunny Panels']);
        $this->getJson('/api/management/businesses')
            ->assertJsonPath('data.*.businessName', ['Able Kitchens', 'Sunny Panels', 'Warm Homes']);
    }

    private function actAs(User $user): void
    {
        $this->actingAs(new AuthenticatedUser($user));
    }
}
