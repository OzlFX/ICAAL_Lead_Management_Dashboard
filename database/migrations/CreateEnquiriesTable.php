<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\ForeignKeyConstraint\ReferentialAction;
use Doctrine\DBAL\Schema\Schema;

/**
 * Enquiries sent from the public enquiry form. home_improvement_id is a
 * foreign key to home_improvements (the form's dropdown).
 */
final class CreateEnquiriesTable extends SchemaMigration
{
    public function getDescription(): string
    {
        return 'Create enquiries (foreign key to home_improvements).';
    }

    public function up(Schema $schema): void
    {
        $this->createTable('enquiries', static fn (TableBlueprint $table) => $table
            ->id()
            ->string('name')
            ->string('email')
            ->string('phone')
            ->foreignId(
                'home_improvement_id',
                references: 'home_improvements',
                constraintName: 'FK_E7F817C16ACA1B37',
                indexName: 'IDX_E7F817C16ACA1B37',
                onDelete: ReferentialAction::RESTRICT,
            )
            ->text('details', nullable: true)
            ->createdAt());
    }

    public function down(Schema $schema): void
    {
        $this->dropTable($schema, 'enquiries');
    }
}
