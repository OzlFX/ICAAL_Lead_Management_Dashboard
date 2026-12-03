<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\Schema;

/**
 * Lead statuses, seeded with fixed ids (App\Enums\LeadStatusType uses the
 * same ids).
 */
final class CreateLeadStatusesTable extends SchemaMigration
{
    /**
     * Literal values: a migration must keep doing exactly what it did when
     * written.
     */
    private const array STATUSES = [
        1 => 'Unallocated',
        2 => 'Allocated',
        3 => 'In Progress',
        4 => 'Won',
        5 => 'Lost',
        6 => 'Rejected',
    ];

    public function getDescription(): string
    {
        return 'Create lead_statuses (Unallocated, Allocated, In Progress, Won, Lost, Rejected).';
    }

    public function up(Schema $schema): void
    {
        $this->createTable('lead_statuses', static fn (TableBlueprint $table) => $table
            ->id()
            ->string('description'));

        foreach (self::STATUSES as $id => $description) {
            $this->addSql('INSERT INTO lead_statuses (id, description) VALUES (?, ?)', [$id, $description]);
        }
    }

    public function down(Schema $schema): void
    {
        $this->dropTable($schema, 'lead_statuses');
    }
}
