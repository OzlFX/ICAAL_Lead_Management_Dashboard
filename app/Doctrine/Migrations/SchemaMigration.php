<?php

declare(strict_types=1);

namespace App\Doctrine\Migrations;

use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\Migrations\AbstractMigration;

/**
 * Base class for every migration: describe tables with TableBlueprint and
 * the connected database platform writes the SQL. No hand-written DDL, so
 * the same migrations run on SQLite, PostgreSQL, MySQL, …
 *
 *   $this->createTable('leads', fn (TableBlueprint $t) => $t->id()->string('name')->createdAt());
 *   $this->alterTable($schema, 'leads', fn (TableBlueprint $t) => $t->text('notes', nullable: true));
 *   $this->dropTable($schema, 'leads');
 *
 * Data changes (UPDATE/INSERT) may use $this->addSql() with portable,
 * standard SQL and bound parameters.
 */
abstract class SchemaMigration extends AbstractMigration
{
    /**
     * Tables as they stand part-way through this migration, so several
     * changes to one table can follow each other in a single up()/down().
     *
     * @var array<string, Table>
     */
    private array $tables = [];

    /**
     * Tables dropped earlier in this migration.
     *
     * @var array<string, true>
     */
    private array $dropped = [];

    /**
     * Tables created in this migration.
     *
     * @var array<string, true>
     */
    private array $created = [];

    /**
     * @param callable(TableBlueprint): TableBlueprint $define
     */
    protected function createTable(string $name, callable $define): void
    {
        $table = $define(TableBlueprint::create($name))->build();

        foreach ($this->platform->getCreateTableSQL($table) as $sql) {
            $this->addSql($sql);
        }

        $this->tables[$this->key($name)] = $table;
        $this->created[$this->key($name)] = true;
        // Dropped and recreated in the same migration: it exists again.
        unset($this->dropped[$this->key($name)]);
    }

    /**
     * @param callable(TableBlueprint): TableBlueprint $define
     */
    protected function alterTable(Schema $schema, string $name, callable $define): void
    {
        $current = $this->currentTable($schema, $name);
        $changed = $define(TableBlueprint::from($current))->build();

        $diff = $this->connection->createSchemaManager()->createComparator()->compareTables($current, $changed);

        if (! $diff->isEmpty()) {
            $statements = $this->platform->getAlterTableSQL($diff);
            $this->guardAgainstSqliteCascadingRebuild($schema, $name, $statements);

            foreach ($statements as $sql) {
                $this->addSql($sql);
            }
        }

        $this->tables[$this->key($name)] = $changed;
    }

    protected function dropTable(Schema $schema, string $name): void
    {
        $this->addSql($this->platform->getDropTableSQL($this->currentTable($schema, $name)->getObjectName()->toString()));

        unset($this->tables[$this->key($name)]);
        $this->dropped[$this->key($name)] = true;
    }

    private function currentTable(Schema $schema, string $name): Table
    {
        return $this->tables[$this->key($name)] ?? $schema->getTable($name);
    }

    /**
     * SQLite can't alter most columns in place, so DBAL rebuilds the table
     * (copy → DROP TABLE → recreate → copy back). With foreign keys enabled,
     * that DROP removes every row first, which cascade-deletes (or, with
     * RESTRICT, is blocked by) the rows of every table pointing at it.
     *
     * Stop before that can happen, i.e. when a referencing table has rows
     * that actually point at this table (a non-NULL foreign key). Rows whose
     * foreign key is NULL aren't touched by the DROP, so with none the
     * rebuild is harmless: for example rolling back an empty database, or
     * one whose leads were never assigned to a business, still works.
     *
     * @param list<string> $statements
     */
    private function guardAgainstSqliteCascadingRebuild(Schema $schema, string $name, array $statements): void
    {
        if (! $this->platform instanceof SQLitePlatform) {
            return;
        }

        $dropsTable = array_filter(
            $statements,
            fn (string $sql): bool => preg_match('/^DROP TABLE\s+"?' . preg_quote($name, '/') . '"?\s*$/i', $sql) === 1,
        );

        if ($dropsTable === []) {
            return;
        }

        $atRisk = [];

        foreach ($this->tablesReferencing($schema, $name) as $table => $columns) {
            if ($this->hasReferencingRows($schema, $table, $columns)) {
                $atRisk[] = $table;
            }
        }

        $this->abortIf(
            $atRisk !== [],
            sprintf(
                'On SQLite this change rebuilds "%s", which would cascade-delete rows in: %s. '
                . 'Split the migration so the referencing tables are dropped/recreated around it, '
                . 'or make the change additive (e.g. a nullable column).',
                $name,
                implode(', ', $atRisk),
            ),
        );
    }

    /**
     * Whether $table already holds a row whose foreign key (any of $columns)
     * is filled in. Tables created earlier in this migration don't exist yet
     * (its SQL runs afterwards), so they're empty.
     *
     * @param list<string> $columns
     */
    private function hasReferencingRows(Schema $schema, string $table, array $columns): bool
    {
        if (! $schema->hasTable($table) || isset($this->created[$this->key($table)])) {
            return false;
        }

        $quoted = $this->platform->quoteSingleIdentifier($table);
        $filled = implode(' OR ', array_map(
            fn (string $column): string => $this->platform->quoteSingleIdentifier($column) . ' IS NOT NULL',
            $columns,
        ));

        return $this->connection->fetchOne("SELECT 1 FROM {$quoted} WHERE {$filled} LIMIT 1") !== false;
    }

    /**
     * The tables with a foreign key to $name, each with the columns of those
     * foreign keys.
     *
     * @return array<string, list<string>>
     */
    private function tablesReferencing(Schema $schema, string $name): array
    {
        $tables = [];

        foreach ($schema->getTables() as $table) {
            $tables[$this->key($table->getObjectName()->getUnqualifiedName()->getValue())] = $table;
        }

        $tables = array_diff_key([...$tables, ...$this->tables], $this->dropped);
        $referencing = [];

        foreach ($tables as $tableName => $table) {
            foreach ($table->getForeignKeys() as $foreignKey) {
                $target = $foreignKey->getReferencedTableName()->getUnqualifiedName()->getValue();

                if ($this->key($target) === $this->key($name) && $tableName !== $this->key($name)) {
                    foreach ($foreignKey->getReferencingColumnNames() as $column) {
                        $referencing[$tableName][] = $column->getIdentifier()->getValue();
                    }
                }
            }
        }

        return array_map(static fn (array $columns): array => array_values(array_unique($columns)), $referencing);
    }

    private function key(string $name): string
    {
        return strtolower($name);
    }
}
