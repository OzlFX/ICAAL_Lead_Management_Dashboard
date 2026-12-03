<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Contracts\Mappers\BusinessesMapperInterface;
use App\Contracts\Mappers\CustomersMapperInterface;
use App\Contracts\Mappers\EnquiriesMapperInterface;
use App\Contracts\Mappers\HomeImprovementsMapperInterface;
use App\Contracts\Mappers\LeadStatusesMapperInterface;
use App\Contracts\Mappers\PortalsMapperInterface;
use App\Contracts\Mappers\RolesMapperInterface;
use App\Contracts\Mappers\UserPermissionsMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\Business;
use App\Entities\Customer;
use App\Entities\Enquiry;
use App\Entities\HomeImprovement;
use App\Entities\LeadStatus;
use App\Entities\Portal;
use App\Entities\Role;
use App\Entities\User;
use App\Entities\UserPermission;
use App\Enums\PortalType;
use App\Enums\LeadStatusType;
use App\Enums\RoleType;
use App\Services\ProfileService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Illuminate\Contracts\Hashing\Hasher;
use LogicException;
use Tests\TestCase;

/**
 * Base for tests that touch the database.
 *
 * phpunit.xml points Doctrine at an in-memory SQLite database. Each test gets
 * a fresh application, so a fresh schema built from the entities, with the
 * portals and roles reference rows that migrations would seed.
 */
abstract class DoctrineTestCase extends TestCase
{
    protected const string PASSWORD = 'Secret-pass-123';

    /** Same rows, same order as the CreateHomeImprovementsTable migration. */
    protected const array HOME_IMPROVEMENTS = [
        'Solar', 'Boiler', 'Air Conditioning', 'Conservatory', 'Bathroom', 'Kitchen', 'General',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $entityManager = $this->entityManager();

        (new SchemaTool($entityManager))->createSchema(
            $entityManager->getMetadataFactory()->getAllMetadata(),
        );

        $this->seedReferenceData();
    }

    protected function entityManager(): EntityManagerInterface
    {
        return $this->app->make(EntityManagerInterface::class);
    }

    /**
     * Drop Doctrine's identity map so the next read really hits the database.
     */
    protected function clearIdentityMap(): void
    {
        $this->entityManager()->clear();
    }

    /**
     * Inserts a user straight through the mappers (no welcome email), with
     * access to $portal in $role. Pass $portal: null for a user with no
     * portal access.
     */
    protected function createUser(
        string $email = 'user@example.com',
        ?PortalType $portal = PortalType::Management,
        RoleType $role = RoleType::Admin,
        string $password = self::PASSWORD,
        ?Business $business = null,
    ): User {
        $user = $this->app->make(UsersMapperInterface::class)->insert(
            new User($email, $this->app->make(Hasher::class)->make($password)),
        );

        if ($portal !== null) {
            $this->grantPortal($user, $portal, $role, $business);
        }

        return $user;
    }

    protected function grantPortal(
        User $user,
        PortalType $portal,
        RoleType $role = RoleType::Admin,
        ?Business $business = null,
    ): UserPermission {
        $permissions = $this->app->make(UserPermissionsMapperInterface::class);
        $permission = $permissions->insert(new UserPermission(
            $user,
            $this->app->make(PortalsMapperInterface::class)->findOrFail($portal->value),
            $this->app->make(RolesMapperInterface::class)->findOrFail($role->value),
            $business,
        ));

        // As in the app: the profile mirrors the user's first permission.
        $this->app->make(ProfileService::class)->syncAccess($user, $permissions->findForUser($user));

        return $permission;
    }

    /**
     * A business of the given type (a home improvement name, e.g. "Solar").
     */
    protected function createBusiness(string $name = 'Acme Installs', string $type = 'Solar'): Business
    {
        return $this->app->make(BusinessesMapperInterface::class)->insert(new Business(
            $name,
            'Pat Contact',
            'pat@' . strtolower(preg_replace('/\W+/', '', $name)) . '.example',
            '01234 567890',
            "1 High Street\nTown",
            'ab1 2cd',
            $this->homeImprovement($type),
        ));
    }

    protected function homeImprovement(string $name): HomeImprovement
    {
        foreach ($this->app->make(HomeImprovementsMapperInterface::class)->findAll() as $improvement) {
            if ($improvement->getName() === $name) {
                return $improvement;
            }
        }

        throw new LogicException("No home improvement called \"{$name}\".");
    }

    /**
     * One row per enum case, in order, so the auto-increment ids on a fresh
     * table match the enum values (as the seeding migration's rows do), plus
     * the home improvements the migration seeds.
     */
    private function seedReferenceData(): void
    {
        $portals = $this->app->make(PortalsMapperInterface::class);
        $roles = $this->app->make(RolesMapperInterface::class);
        $improvements = $this->app->make(HomeImprovementsMapperInterface::class);

        foreach (PortalType::cases() as $portal) {
            self::assertSeededId($portal->value, $portals->insert(new Portal($portal->label()))->getId());
        }

        foreach (RoleType::cases() as $role) {
            self::assertSeededId($role->value, $roles->insert(new Role($role->label()))->getId());
        }

        foreach (self::HOME_IMPROVEMENTS as $name) {
            $improvements->insert(new HomeImprovement($name));
        }

        $statuses = $this->app->make(LeadStatusesMapperInterface::class);

        foreach (LeadStatusType::cases() as $status) {
            self::assertSeededId($status->value, $statuses->insert(new LeadStatus($status->label()))->getId());
        }
    }

    /**
     * An enquiry (lead) from a new customer, optionally already assigned to
     * $business (status Allocated; otherwise Unallocated).
     */
    protected function createEnquiry(
        string $name = 'Sam Client',
        string $email = 'sam@client.example',
        string $improvement = 'Solar',
        ?Business $assignedTo = null,
        ?string $details = null,
        string $source = Enquiry::SOURCE_ENQUIRY_FORM,
    ): Enquiry {
        // One customer per email, as in the app.
        $customers = $this->app->make(CustomersMapperInterface::class);
        $customer = $customers->findByEmail(Customer::normaliseEmail($email))
            ?? $customers->insert(new Customer($name, $email, '01234 567890', "1 Client Road\nTown", 'cl1 1nt'));
        $statuses = $this->app->make(LeadStatusesMapperInterface::class);

        $enquiry = new Enquiry(
            $customer,
            $this->homeImprovement($improvement),
            $statuses->findOrFail(LeadStatusType::Unallocated->value),
            $source,
            $details,
        );

        if ($assignedTo !== null) {
            $enquiry->allocate($assignedTo, $statuses->findOrFail(LeadStatusType::Allocated->value));
        }

        return $this->app->make(EnquiriesMapperInterface::class)->insert($enquiry);
    }

    private static function assertSeededId(int $expected, ?int $actual): void
    {
        if ($expected !== $actual) {
            throw new LogicException("Reference row got id {$actual}, expected {$expected}. Keep enum values 1, 2, 3, …");
        }
    }
}
