<?php

declare(strict_types=1);

namespace App\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\ColumnEditor;
use Doctrine\DBAL\Schema\ForeignKeyConstraint;
use Doctrine\DBAL\Schema\ForeignKeyConstraint\ReferentialAction;
use Doctrine\DBAL\Schema\Index;
use Doctrine\DBAL\Schema\Index\IndexType;
use Doctrine\DBAL\Schema\PrimaryKeyConstraint;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Schema\TableEditor;
use Doctrine\DBAL\Types\Types;

/**
 * Database-agnostic description of a table, used by migrations.
 *
 * A wrapper over DBAL's schema editor: migrations describe WHAT the table
 * looks like, and the connected database platform decides the SQL. The same
 * migration therefore runs on SQLite, PostgreSQL, MySQL, …
 *
 * Column types mirror the ones used in app/Entities, so migrations and
 * entity mappings line up (checked by `php artisan orm:validate-schema`).
 */
final class TableBlueprint
{
    private function __construct(private readonly TableEditor $editor)
    {
    }

    public static function create(string $name): self
    {
        return new self(Table::editor()->setUnquotedName($name));
    }

    public static function from(Table $table): self
    {
        return new self($table->edit());
    }

    /*
    |--------------------------------------------------------------------------
    | Columns
    |--------------------------------------------------------------------------
    */

    /**
     * Auto-incrementing integer primary key (matches the HasIntegerId trait).
     */
    public function id(string $name = 'id'): self
    {
        $this->addColumn($name, Types::INTEGER, static fn (ColumnEditor $c) => $c->setAutoincrement(true));
        $this->editor->addPrimaryKeyConstraint(
            PrimaryKeyConstraint::editor()->setUnquotedColumnNames($name)->create(),
        );

        return $this;
    }

    public function string(string $name, int $length = 255, bool $nullable = false): self
    {
        return $this->addColumn(
            $name,
            Types::STRING,
            static fn (ColumnEditor $c) => $c->setLength($length)->setNotNull(! $nullable),
        );
    }

    public function text(string $name, bool $nullable = false): self
    {
        return $this->addColumn($name, Types::TEXT, static fn (ColumnEditor $c) => $c->setNotNull(! $nullable));
    }

    public function json(string $name, bool $nullable = false): self
    {
        return $this->addColumn($name, Types::JSON, static fn (ColumnEditor $c) => $c->setNotNull(! $nullable));
    }

    public function integer(string $name, bool $nullable = false): self
    {
        return $this->addColumn($name, Types::INTEGER, static fn (ColumnEditor $c) => $c->setNotNull(! $nullable));
    }

    public function dateTime(string $name, bool $nullable = false): self
    {
        return $this->addColumn(
            $name,
            Types::DATETIME_IMMUTABLE,
            static fn (ColumnEditor $c) => $c->setNotNull(! $nullable),
        );
    }

    /**
     * Matches the HasCreatedAt entity trait.
     */
    public function createdAt(): self
    {
        return $this->dateTime('created_at');
    }

    /**
     * Matches the HasUpdatedAt entity trait.
     */
    public function updatedAt(): self
    {
        return $this->dateTime('updated_at');
    }

    /**
     * Integer column + index + foreign key to "$references(id)".
     *
     * Index and constraint names are explicit so they match what Doctrine
     * generates for the entity's #[ORM\JoinColumn].
     */
    public function foreignId(
        string $column,
        string $references,
        string $constraintName,
        string $indexName,
        ReferentialAction $onDelete = ReferentialAction::CASCADE,
    ): self {
        $this->integer($column);
        $this->index($indexName, $column);

        $this->editor->addForeignKeyConstraint(
            ForeignKeyConstraint::editor()
                ->setUnquotedName($constraintName)
                ->setUnquotedReferencingColumnNames($column)
                ->setUnquotedReferencedTableName($references)
                ->setUnquotedReferencedColumnNames('id')
                ->setOnDeleteAction($onDelete)
                ->create(),
        );

        return $this;
    }

    /*
    |--------------------------------------------------------------------------
    | Indexes
    |--------------------------------------------------------------------------
    */

    public function unique(string $indexName, string $column, string ...$moreColumns): self
    {
        return $this->addIndex(IndexType::UNIQUE, $indexName, $column, ...$moreColumns);
    }

    public function index(string $indexName, string $column, string ...$moreColumns): self
    {
        return $this->addIndex(IndexType::REGULAR, $indexName, $column, ...$moreColumns);
    }

    /*
    |--------------------------------------------------------------------------
    | Changing existing columns
    |--------------------------------------------------------------------------
    */

    public function required(string $column, string ...$moreColumns): self
    {
        return $this->modifyColumns(static fn (ColumnEditor $c) => $c->setNotNull(true), $column, ...$moreColumns);
    }

    public function nullable(string $column, string ...$moreColumns): self
    {
        return $this->modifyColumns(static fn (ColumnEditor $c) => $c->setNotNull(false), $column, ...$moreColumns);
    }

    public function dropColumn(string $column, string ...$moreColumns): self
    {
        foreach ([$column, ...$moreColumns] as $name) {
            $this->editor->dropColumnByUnquotedName($name);
        }

        return $this;
    }

    public function build(): Table
    {
        return $this->editor->create();
    }

    /*
    |--------------------------------------------------------------------------
    | Internals
    |--------------------------------------------------------------------------
    */

    /**
     * @param callable(ColumnEditor): ColumnEditor $configure
     */
    private function addColumn(string $name, string $type, callable $configure): self
    {
        $column = Column::editor()->setUnquotedName($name)->setTypeName($type)->setNotNull(true);

        $this->editor->addColumn($configure($column)->create());

        return $this;
    }

    /**
     * @param callable(ColumnEditor): ColumnEditor $modification
     */
    private function modifyColumns(callable $modification, string ...$columns): self
    {
        foreach ($columns as $name) {
            $this->editor->modifyColumnByUnquotedName($name, $modification);
        }

        return $this;
    }

    private function addIndex(IndexType $type, string $indexName, string ...$columns): self
    {
        $this->editor->addIndex(
            Index::editor()
                ->setUnquotedName($indexName)
                ->setType($type)
                ->setUnquotedColumnNames(...$columns)
                ->create(),
        );

        return $this;
    }
}
