<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\Schema;

/**
 * Drops management_permissions: it was never used (always empty). What each
 * portal permission allows lives in App\Enums\Ability. Nothing references
 * the table, so dropping it touches no other table.
 */
final class DropManagementPermissionsTable extends SchemaMigration
{
    public function getDescription(): string
    {
        return 'Drop management_permissions (unused).';
    }

    public function up(Schema $schema): void
    {
        $this->dropTable($schema, 'management_permissions');
    }

    public function down(Schema $schema): void
    {
        // As CreateManagementPermissionsTable made it.
        $this->createTable('management_permissions', static fn (TableBlueprint $table) => $table
            ->id()
            ->text('description'));
    }
}
