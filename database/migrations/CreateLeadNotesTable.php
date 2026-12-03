<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\ForeignKeyConstraint\ReferentialAction;
use Doctrine\DBAL\Schema\Schema;

/**
 * Notes installer businesses write on their leads: the lead, the business
 * that wrote it, its author (SET NULL if the user is deleted) and the text.
 */
final class CreateLeadNotesTable extends SchemaMigration
{
    public function getDescription(): string
    {
        return 'Create lead_notes (installer notes on leads).';
    }

    public function up(Schema $schema): void
    {
        $this->createTable('lead_notes', static fn (TableBlueprint $table) => $table
            ->id()
            ->text('body')
            ->createdAt()
            ->foreignId(
                'enquiry_id',
                references: 'enquiries',
                constraintName: 'FK_67FC6B03BD918DFF',
                indexName: 'IDX_67FC6B03BD918DFF',
            )
            ->foreignUuid(
                'business_id',
                references: 'businesses',
                constraintName: 'FK_67FC6B03A89DB457',
                indexName: 'IDX_67FC6B03A89DB457',
                onDelete: ReferentialAction::RESTRICT,
            )
            ->foreignUuid(
                'author',
                references: 'users',
                constraintName: 'FK_67FC6B03BDAFD8C8',
                indexName: 'IDX_67FC6B03BDAFD8C8',
                onDelete: ReferentialAction::SET_NULL,
                nullable: true,
            ));
    }

    public function down(Schema $schema): void
    {
        $this->dropTable($schema, 'lead_notes');
    }
}
