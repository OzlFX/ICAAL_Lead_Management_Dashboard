<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\ForeignKeyConstraint\ReferentialAction;
use Doctrine\DBAL\Schema\Schema;

/**
 * A record of each email sent to a lead's customer from the Leads page: the
 * lead, the business that sent it (NULL from Management), who wrote it
 * (SET NULL if the user is deleted), the from/to addresses, subject and
 * message. Starts empty: earlier emails were never recorded by the app.
 */
final class CreateLeadEmailsTable extends SchemaMigration
{
    public function getDescription(): string
    {
        return 'Create lead_emails (emails sent to leads\' customers).';
    }

    public function up(Schema $schema): void
    {
        $this->createTable('lead_emails', static fn (TableBlueprint $table) => $table
            ->id()
            ->string('from_address')
            ->string('from_name', nullable: true)
            ->string('to_address')
            ->string('to_name', nullable: true)
            ->string('subject')
            ->text('message')
            ->createdAt()
            ->foreignId(
                'enquiry_id',
                references: 'enquiries',
                constraintName: 'FK_31E0912EBD918DFF',
                indexName: 'IDX_31E0912EBD918DFF',
            )
            ->foreignUuid(
                'business_id',
                references: 'businesses',
                constraintName: 'FK_31E0912EA89DB457',
                indexName: 'IDX_31E0912EA89DB457',
                onDelete: ReferentialAction::RESTRICT,
                nullable: true,
            )
            ->foreignUuid(
                'sent_by',
                references: 'users',
                constraintName: 'FK_31E0912EC378DCF6',
                indexName: 'IDX_31E0912EC378DCF6',
                onDelete: ReferentialAction::SET_NULL,
                nullable: true,
            ));
    }

    public function down(Schema $schema): void
    {
        $this->dropTable($schema, 'lead_emails');
    }
}
