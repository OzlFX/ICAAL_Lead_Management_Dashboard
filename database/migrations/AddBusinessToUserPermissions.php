<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\ForeignKeyConstraint\ReferentialAction;
use Doctrine\DBAL\Schema\Schema;

/**
 * Links a portal permission to the business the user works for (used by the
 * Installer portal). Nullable: Management access has no business, and
 * existing rows keep working.
 *
 * Added to user_permissions rather than users: on SQLite a new foreign key
 * rebuilds the table, and rebuilding "users" would cascade-delete every
 * permission. Nothing references user_permissions, so rebuilding it is safe.
 */
final class AddBusinessToUserPermissions extends SchemaMigration
{
    public function getDescription(): string
    {
        return 'Add business_id to user_permissions (foreign key to businesses).';
    }

    public function up(Schema $schema): void
    {
        $this->alterTable($schema, 'user_permissions', static fn (TableBlueprint $table) => $table
            ->foreignUuid(
                'business_id',
                references: 'businesses',
                constraintName: 'FK_84F605FAA89DB457',
                indexName: 'IDX_84F605FAA89DB457',
                onDelete: ReferentialAction::RESTRICT,
                nullable: true,
            ));
    }

    public function down(Schema $schema): void
    {
        $this->alterTable($schema, 'user_permissions', static fn (TableBlueprint $table) => $table
            ->dropForeignKey('FK_84F605FAA89DB457')
            ->dropIndex('IDX_84F605FAA89DB457')
            ->dropColumn('business_id'));
    }
}
