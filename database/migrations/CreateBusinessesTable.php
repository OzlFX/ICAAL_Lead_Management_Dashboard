<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\ForeignKeyConstraint\ReferentialAction;
use Doctrine\DBAL\Schema\Schema;

/**
 * Installer businesses (created and edited by Super Admins). "type" is the
 * home improvement the business works on: it sees enquiries of that type.
 */
final class CreateBusinessesTable extends SchemaMigration
{
    public function getDescription(): string
    {
        return 'Create businesses (with a type: foreign key to home_improvements).';
    }

    public function up(Schema $schema): void
    {
        $this->createTable('businesses', static fn (TableBlueprint $table) => $table
            ->uuidId()
            ->string('business_name')
            ->string('primary_contact_name')
            ->string('primary_contact_email')
            ->string('phone')
            ->text('address')
            ->string('postcode')
            ->foreignId(
                'type',
                references: 'home_improvements',
                constraintName: 'FK_2DCA55EC8CDE5729',
                indexName: 'IDX_2DCA55EC8CDE5729',
                onDelete: ReferentialAction::RESTRICT,
            ));
    }

    public function down(Schema $schema): void
    {
        $this->dropTable($schema, 'businesses');
    }
}
