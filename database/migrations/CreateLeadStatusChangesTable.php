<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use DateTimeImmutable;
use Doctrine\DBAL\Schema\ForeignKeyConstraint\ReferentialAction;
use Doctrine\DBAL\Schema\Schema;

/**
 * Each lead's status history: one row per status it was given, with the
 * business it was with, who set it (changed_by → users, SET NULL if the user
 * is deleted) and in which portal.
 *
 * Existing enquiries get the history that is known for certain: Unallocated
 * when they arrived, plus their current status (if different) as of now,
 * with no user or portal ("not recorded").
 */
final class CreateLeadStatusChangesTable extends SchemaMigration
{
    private const int UNALLOCATED = 1;

    public function getDescription(): string
    {
        return 'Create lead_status_changes (each lead\'s status history); backfill existing enquiries.';
    }

    public function up(Schema $schema): void
    {
        $this->createTable('lead_status_changes', static fn (TableBlueprint $table) => $table
            ->id()
            ->createdAt()
            ->foreignId(
                'enquiry_id',
                references: 'enquiries',
                constraintName: 'FK_6815261EBD918DFF',
                indexName: 'IDX_6815261EBD918DFF',
            )
            ->foreignId(
                'status_id',
                references: 'lead_statuses',
                constraintName: 'FK_6815261E6BF700BD',
                indexName: 'IDX_6815261E6BF700BD',
                onDelete: ReferentialAction::RESTRICT,
            )
            ->foreignUuid(
                'business_id',
                references: 'businesses',
                constraintName: 'FK_6815261EA89DB457',
                indexName: 'IDX_6815261EA89DB457',
                onDelete: ReferentialAction::RESTRICT,
                nullable: true,
            )
            ->foreignUuid(
                'changed_by',
                references: 'users',
                constraintName: 'FK_6815261E10BC6D9F',
                indexName: 'IDX_6815261E10BC6D9F',
                onDelete: ReferentialAction::SET_NULL,
                nullable: true,
            )
            ->foreignId(
                'portal_id',
                references: 'portals',
                constraintName: 'FK_6815261EB887E1DD',
                indexName: 'IDX_6815261EB887E1DD',
                onDelete: ReferentialAction::RESTRICT,
                nullable: true,
            ));

        // Every enquiry arrived Unallocated, from the enquiry form.
        $this->addSql(
            'INSERT INTO lead_status_changes (enquiry_id, status_id, created_at) SELECT id, ?, created_at FROM enquiries',
            [self::UNALLOCATED],
        );
        // Where it has moved on since, record where it stands now.
        $this->addSql(
            'INSERT INTO lead_status_changes (enquiry_id, status_id, business_id, created_at) '
            . 'SELECT id, status_id, business_id, ? FROM enquiries WHERE status_id <> ?',
            [(new DateTimeImmutable())->format('Y-m-d H:i:s'), self::UNALLOCATED],
        );
    }

    public function down(Schema $schema): void
    {
        $this->dropTable($schema, 'lead_status_changes');
    }
}
