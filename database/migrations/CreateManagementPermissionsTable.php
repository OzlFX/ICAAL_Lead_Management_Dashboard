<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\Schema;

/**
 * The permissions that can exist in the Management portal (empty for now).
 */
final class CreateManagementPermissionsTable extends SchemaMigration
{
    public function getDescription(): string
    {
        return 'Create management_permissions.';
    }

    public function up(Schema $schema): void
    {
        $this->createTable('management_permissions', static fn (TableBlueprint $table) => $table
            ->id()
            ->text('description'));
    }

    public function down(Schema $schema): void
    {
        $this->dropTable($schema, 'management_permissions');
    }
}
