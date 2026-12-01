<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\ForeignKeyConstraint\ReferentialAction;
use Doctrine\DBAL\Schema\Schema;

/**
 * Which portals each user may use, and their role in each: one row per user
 * per portal.
 *
 * Foreign keys: user_id → users (deleting a user deletes their rows),
 * portal_id → portals and role_id → roles (a portal or role still in use
 * can't be deleted). Created after the tables it points at.
 */
final class CreateUserPermissionsTable extends SchemaMigration
{
    public function getDescription(): string
    {
        return 'Create user_permissions with foreign keys to users, portals and roles.';
    }

    public function up(Schema $schema): void
    {
        $this->createTable('user_permissions', static fn (TableBlueprint $table) => $table
            ->uuidId()
            ->foreignUuid(
                'user_id',
                references: 'users',
                constraintName: 'FK_84F605FAA76ED395',
                indexName: 'IDX_84F605FAA76ED395',
            )
            ->foreignId(
                'portal_id',
                references: 'portals',
                constraintName: 'FK_84F605FAB887E1DD',
                indexName: 'IDX_84F605FAB887E1DD',
                onDelete: ReferentialAction::RESTRICT,
            )
            ->foreignId(
                'role_id',
                references: 'roles',
                constraintName: 'FK_84F605FAD60322AC',
                indexName: 'IDX_84F605FAD60322AC',
                onDelete: ReferentialAction::RESTRICT,
            )
            ->unique('uniq_user_permissions_user_portal', 'user_id', 'portal_id'));
    }

    public function down(Schema $schema): void
    {
        $this->dropTable($schema, 'user_permissions');
    }
}
