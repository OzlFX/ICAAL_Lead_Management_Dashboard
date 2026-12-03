<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use App\Enums\LeadStatusType;
use App\Enums\PortalType;
use App\Enums\RoleType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Name\OptionallyQualifiedName;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\Exception\AbortMigration;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use PHPUnit\Framework\Attributes\Test;
use Psr\Log\NullLogger;
use Tests\TestCase;

/**
 * Runs the real migrations (not SchemaTool) against a fresh in-memory
 * database, proving they build exactly what the entities describe.
 */
final class MigrationsTest extends TestCase
{
    private const string MIGRATIONS_TABLE = 'doctrine_migration_versions';

    #[Test]
    public function migratingUpBuildsExactlyTheEntitySchema(): void
    {
        $this->artisan('migrations:migrate', ['--no-interaction' => true])->assertSuccessful();

        self::assertSame([], $this->schemaDifferences());
    }

    #[Test]
    public function portalsAndRolesAreSeededWithTheIdsTheEnumsUse(): void
    {
        $this->artisan('migrations:migrate', ['--no-interaction' => true])->assertSuccessful();

        $portals = array_map(
            static fn (PortalType $portal): array => ['id' => $portal->value, 'portal_name' => $portal->label()],
            PortalType::cases(),
        );
        $roles = array_map(
            static fn (RoleType $role): array => ['id' => $role->value, 'role_name' => $role->label()],
            RoleType::cases(),
        );

        self::assertEquals($portals, $this->connection()->fetchAllAssociative('SELECT id, portal_name FROM portals ORDER BY id'));
        self::assertEquals($roles, $this->connection()->fetchAllAssociative('SELECT id, role_name FROM roles ORDER BY id'));
    }

    #[Test]
    public function existingUsersGetAProfileFromTheirFirstPermission(): void
    {
        $this->artisan('migrations:migrate', [
            'version' => 'Database\Migrations\AddReplyToToCaughtEmails',
            '--no-interaction' => true,
        ])->assertSuccessful();

        $this->connection()->insert('users', [
            'id' => '00000000-0000-4000-8000-000000000001',
            'email' => 'old@example.com',
            'password' => 'hash',
            'created_at' => '2026-01-01 00:00:00',
        ]);

        // Management (portal 1) and Installer (portal 2): the profile takes portal 1.
        foreach ([[2, 3, '00000000-0000-4000-8000-0000000000a2'], [1, 2, '00000000-0000-4000-8000-0000000000a1']] as [$portal, $role, $id]) {
            $this->connection()->insert('user_permissions', [
                'id' => $id,
                'user_id' => '00000000-0000-4000-8000-000000000001',
                'portal_id' => $portal,
                'role_id' => $role,
            ]);
        }

        $this->app->make(ConsoleKernel::class)->setArtisan(null);
        $this->artisan('migrations:migrate', ['--no-interaction' => true])->assertSuccessful();

        self::assertEquals(
            [['user_id' => '00000000-0000-4000-8000-000000000001', 'portal_access' => 1, 'role' => 2, 'business' => null, 'name' => null]],
            $this->connection()->fetchAllAssociative('SELECT user_id, portal_access, role, business, name FROM profiles'),
        );
        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            (string) $this->connection()->fetchOne('SELECT id FROM profiles'),
        );
        self::assertSame([], $this->schemaDifferences());
    }

    #[Test]
    public function leadStatusesAreSeededWithTheIdsTheEnumUses(): void
    {
        $this->artisan('migrations:migrate', ['--no-interaction' => true])->assertSuccessful();

        $statuses = array_map(
            static fn (LeadStatusType $s): array => ['id' => $s->value, 'description' => $s->label()],
            LeadStatusType::cases(),
        );

        self::assertEquals($statuses, $this->connection()->fetchAllAssociative('SELECT id, description FROM lead_statuses ORDER BY id'));
    }

    #[Test]
    public function existingEnquiriesMoveTheirContactDetailsToACustomer(): void
    {
        $this->artisan('migrations:migrate', [
            'version' => 'Database\Migrations\CreateProfilesTable',
            '--no-interaction' => true,
        ])->assertSuccessful();

        $this->connection()->insert('enquiries', [
            'name' => 'Old Client',
            'email' => 'old@client.example',
            'phone' => '01234 567890',
            'home_improvement_id' => 1,
            'details' => 'Panels please',
            'created_at' => '2026-01-01 00:00:00',
        ]);

        $this->app->make(ConsoleKernel::class)->setArtisan(null);
        $this->artisan('migrations:migrate', ['--no-interaction' => true])->assertSuccessful();

        $row = $this->connection()->fetchAssociative(
            'SELECT e.details, e.status_id, e.business_id, c.name, c.email, c.phone, c.address, c.postcode '
            . 'FROM enquiries e JOIN customers c ON c.id = e.customer_id',
        );

        self::assertEquals([
            'details' => 'Panels please',
            'status_id' => 1,
            'business_id' => null,
            'name' => 'Old Client',
            'email' => 'old@client.example',
            'phone' => '01234 567890',
            'address' => null,
            'postcode' => null,
        ], $row);
        self::assertSame([], $this->schemaDifferences());

        // And back: the contact details return to the enquiry. Rolling back
        // AddSourceToEnquiries rebuilds "enquiries" on SQLite, which the guard
        // refuses while status history points at it, so clear that first.
        $this->connection()->executeStatement('DELETE FROM lead_status_changes');
        $this->app->make(ConsoleKernel::class)->setArtisan(null);
        $this->artisan('migrations:migrate', [
            'version' => 'Database\Migrations\CreateProfilesTable',
            '--no-interaction' => true,
        ])->assertSuccessful();

        self::assertSame(
            ['name' => 'Old Client', 'email' => 'old@client.example', 'phone' => '01234 567890'],
            $this->connection()->fetchAssociative('SELECT name, email, phone FROM enquiries'),
        );
    }

    #[Test]
    public function existingLeadsGetTheHistoryThatIsKnown(): void
    {
        $this->artisan('migrations:migrate', [
            'version' => 'Database\Migrations\MoveEnquiryContactsToCustomers',
            '--no-interaction' => true,
        ])->assertSuccessful();

        $this->connection()->insert('customers', [
            'id' => '00000000-0000-4000-8000-0000000000c1',
            'name' => 'Old Client',
            'email' => 'old@client.example',
            'phone' => '01234 567890',
        ]);

        // One lead still Unallocated, one that has moved on to Won (status 4).
        foreach ([1 => 1, 2 => 4] as $id => $status) {
            $this->connection()->insert('enquiries', [
                'id' => $id,
                'customer_id' => '00000000-0000-4000-8000-0000000000c1',
                'home_improvement_id' => 1,
                'status_id' => $status,
                'created_at' => '2026-01-0' . $id . ' 09:00:00',
            ]);
        }

        $this->app->make(ConsoleKernel::class)->setArtisan(null);
        $this->artisan('migrations:migrate', ['--no-interaction' => true])->assertSuccessful();

        $rows = $this->connection()->fetchAllAssociative(
            'SELECT enquiry_id, status_id, business_id, changed_by, portal_id, created_at FROM lead_status_changes ORDER BY enquiry_id, id',
        );

        self::assertCount(3, $rows);
        // Both arrived Unallocated, when they were sent.
        self::assertEquals(['enquiry_id' => 1, 'status_id' => 1, 'created_at' => '2026-01-01 09:00:00'], array_intersect_key($rows[0], array_flip(['enquiry_id', 'status_id', 'created_at'])));
        self::assertEquals(['enquiry_id' => 2, 'status_id' => 1, 'created_at' => '2026-01-02 09:00:00'], array_intersect_key($rows[1], array_flip(['enquiry_id', 'status_id', 'created_at'])));
        // The Won lead also gets its current status, with no user or portal.
        self::assertEquals(['enquiry_id' => 2, 'status_id' => 4, 'business_id' => null, 'changed_by' => null, 'portal_id' => null], array_diff_key($rows[2], ['created_at' => true]));
        self::assertSame([], $this->schemaDifferences());
    }

    #[Test]
    public function existingEnquiriesAreBackfilledAsFromTheForm(): void
    {
        $this->artisan('migrations:migrate', [
            'version' => 'Database\Migrations\CreateLeadEmailsTable',
            '--no-interaction' => true,
        ])->assertSuccessful();

        $this->connection()->insert('customers', [
            'id' => '00000000-0000-4000-8000-0000000000c1',
            'name' => 'Old Client',
            'email' => 'old@client.example',
            'phone' => '01234 567890',
        ]);
        $this->connection()->insert('enquiries', [
            'id' => 1,
            'customer_id' => '00000000-0000-4000-8000-0000000000c1',
            'home_improvement_id' => 1,
            'status_id' => 1,
            'created_at' => '2026-01-01 09:00:00',
        ]);
        // A history row pointing at the enquiry: adding the column must not
        // rebuild "enquiries" (which would cascade-delete it).
        $this->connection()->insert('lead_status_changes', [
            'enquiry_id' => 1,
            'status_id' => 1,
            'created_at' => '2026-01-01 09:00:00',
        ]);

        $this->app->make(ConsoleKernel::class)->setArtisan(null);
        $this->artisan('migrations:migrate', ['--no-interaction' => true])->assertSuccessful();

        self::assertSame('form/site', $this->connection()->fetchOne('SELECT source FROM enquiries WHERE id = 1'));
        self::assertSame(1, (int) $this->connection()->fetchOne('SELECT COUNT(*) FROM lead_status_changes'));
        self::assertSame([], $this->schemaDifferences());
    }

    #[Test]
    public function customersWithTheSameEmailAreMergedAndEmailsLowerCased(): void
    {
        $this->artisan('migrations:migrate', [
            'version' => 'Database\Migrations\AddArchivedToBusinesses',
            '--no-interaction' => true,
        ])->assertSuccessful();

        $customer = fn (string $n, string $name, string $email) => $this->connection()->insert('customers', [
            'id' => "00000000-0000-4000-8000-00000000000{$n}",
            'name' => $name,
            'email' => $email,
            'phone' => '01234 567890',
        ]);
        $customer('1', 'Old Sam', 'Sam@Client.example');
        $customer('2', 'New Sam', ' sam@client.EXAMPLE ');
        $customer('3', 'Kim', 'KIM@client.example');
        $customer('4', 'Sam Without Leads', 'sam@client.example');

        $enquiry = fn (int $id, string $n, string $at) => $this->connection()->insert('enquiries', [
            'id' => $id,
            'customer_id' => "00000000-0000-4000-8000-00000000000{$n}",
            'home_improvement_id' => 1,
            'status_id' => 1,
            'source' => 'form/site',
            'created_at' => $at,
        ]);
        $enquiry(1, '1', '2026-01-01 09:00:00');
        $enquiry(2, '2', '2026-02-01 09:00:00');
        $enquiry(3, '3', '2026-03-01 09:00:00');

        $this->app->make(ConsoleKernel::class)->setArtisan(null);
        $this->artisan('migrations:migrate', ['--no-interaction' => true])->assertSuccessful();

        // Sam's newest enquiry's customer is kept, with both enquiries.
        self::assertSame(
            [
                ['id' => '00000000-0000-4000-8000-000000000002', 'name' => 'New Sam', 'email' => 'sam@client.example'],
                ['id' => '00000000-0000-4000-8000-000000000003', 'name' => 'Kim', 'email' => 'kim@client.example'],
            ],
            $this->connection()->fetchAllAssociative('SELECT id, name, email FROM customers ORDER BY id'),
        );
        self::assertSame(
            ['00000000-0000-4000-8000-000000000002', '00000000-0000-4000-8000-000000000002', '00000000-0000-4000-8000-000000000003'],
            $this->connection()->fetchFirstColumn('SELECT customer_id FROM enquiries ORDER BY id'),
        );
        self::assertSame([], $this->schemaDifferences());
    }

    #[Test]
    public function homeImprovementsAreSeeded(): void
    {
        $this->artisan('migrations:migrate', ['--no-interaction' => true])->assertSuccessful();

        self::assertSame(
            ['Solar', 'Boiler', 'Air Conditioning', 'Conservatory', 'Bathroom', 'Kitchen', 'General'],
            $this->connection()->fetchFirstColumn('SELECT improvement FROM home_improvements ORDER BY id'),
        );
    }

    #[Test]
    public function recreatingUsersRemovesTheOldUsersAndTheirTokens(): void
    {
        $this->artisan('migrations:migrate', [
            'version' => 'Database\Migrations\CreateManagementPermissionsTable',
            '--no-interaction' => true,
        ])->assertSuccessful();

        $this->connection()->insert('users', [
            'name' => 'Old User',
            'email' => 'old@example.com',
            'password' => 'hash',
            'type' => 'admin',
            'created_at' => '2026-01-01 00:00:00',
            'updated_at' => '2026-01-01 00:00:00',
        ]);

        $this->app->make(ConsoleKernel::class)->setArtisan(null);
        $this->artisan('migrations:migrate', ['--no-interaction' => true])->assertSuccessful();

        self::assertSame(0, (int) $this->connection()->fetchOne('SELECT COUNT(*) FROM users'));
        self::assertSame([], $this->schemaDifferences());
    }

    #[Test]
    public function migratingDownRemovesEveryTable(): void
    {
        $this->artisan('migrations:migrate', ['--no-interaction' => true])->assertSuccessful();

        // Doctrine freezes migration objects once run. In the CLI each command
        // is a new process; here, rebuild the console app to get fresh ones.
        $this->app->make(ConsoleKernel::class)->setArtisan(null);

        $this->artisan('migrations:migrate', ['version' => 'first', '--no-interaction' => true])->assertSuccessful();

        $tables = array_map(
            static fn (OptionallyQualifiedName $name): string => $name->getUnqualifiedName()->getValue(),
            $this->connection()->createSchemaManager()->introspectTableNames(),
        );

        self::assertSame([], array_values(array_diff($tables, [self::MIGRATIONS_TABLE])));
    }

    #[Test]
    public function aSqliteRebuildThatWouldCascadeDeleteIsBlocked(): void
    {
        $this->artisan('migrations:migrate', ['--no-interaction' => true])->assertSuccessful();

        // A user with a permission: the rows a rebuild of "users" would delete.
        $this->connection()->insert('users', [
            'id' => '00000000-0000-4000-8000-000000000001',
            'email' => 'kept@example.com',
            'password' => 'hash',
            'created_at' => '2026-01-01 00:00:00',
        ]);
        $this->connection()->insert('user_permissions', [
            'id' => '00000000-0000-4000-8000-000000000002',
            'user_id' => '00000000-0000-4000-8000-000000000001',
            'portal_id' => 1,
            'role_id' => 3,
        ]);

        $this->expectException(AbortMigration::class);
        $this->expectExceptionMessageMatches('/cascade-delete rows in: user_permissions\./');

        $this->rebuildUsers();
    }

    #[Test]
    public function aSqliteRebuildIsAllowedWhenNothingWouldBeLost(): void
    {
        $this->artisan('migrations:migrate', ['--no-interaction' => true])->assertSuccessful();

        // Same rebuild, but no table pointing at "users" has rows.
        $this->rebuildUsers();

        $this->addToAssertionCount(1);
    }

    /**
     * Making a column nullable on SQLite rebuilds "users"; the DROP inside
     * that rebuild empties every table pointing at it.
     */
    private function rebuildUsers(): void
    {
        $migration = new class ($this->connection(), new NullLogger()) extends SchemaMigration {
            public function up(Schema $schema): void
            {
                $this->alterTable($schema, 'users', static fn (TableBlueprint $t) => $t->nullable('email'));
            }
        };

        $migration->up($this->connection()->createSchemaManager()->introspectSchema());
    }

    /**
     * SQL Doctrine would need to make the database match the entities
     * (ignoring Doctrine Migrations' own bookkeeping table).
     *
     * @return list<string>
     */
    private function schemaDifferences(): array
    {
        $entityManager = $this->app->make(EntityManagerInterface::class);

        $sql = (new SchemaTool($entityManager))->getUpdateSchemaSql(
            $entityManager->getMetadataFactory()->getAllMetadata(),
        );

        return array_values(array_filter(
            $sql,
            static fn (string $statement): bool => ! str_contains($statement, self::MIGRATIONS_TABLE),
        ));
    }

    private function connection(): Connection
    {
        return $this->app->make(EntityManagerInterface::class)->getConnection();
    }
}
