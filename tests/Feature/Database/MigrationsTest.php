<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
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

        // Making a column required on SQLite rebuilds "users"; the DROP inside
        // that rebuild would cascade-delete password_reset_tokens rows.
        $migration = new class ($this->connection(), new NullLogger()) extends SchemaMigration {
            public function up(Schema $schema): void
            {
                $this->alterTable($schema, 'users', static fn (TableBlueprint $t) => $t->nullable('name'));
            }
        };

        $this->expectException(AbortMigration::class);
        $this->expectExceptionMessageMatches('/cascade-delete rows in: password_reset_tokens/');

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
