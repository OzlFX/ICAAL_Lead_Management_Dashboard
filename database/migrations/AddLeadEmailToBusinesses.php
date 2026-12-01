<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\Schema;

/**
 * The address replies to a business's lead emails go to. NULL means "use the
 * primary contact email". Nullable and added in place, so SQLite doesn't
 * rebuild "businesses" (which user_permissions references).
 */
final class AddLeadEmailToBusinesses extends SchemaMigration
{
    public function getDescription(): string
    {
        return 'Add lead_email to businesses.';
    }

    public function up(Schema $schema): void
    {
        $this->alterTable($schema, 'businesses', static fn (TableBlueprint $table) => $table
            ->string('lead_email', nullable: true));
    }

    public function down(Schema $schema): void
    {
        $this->alterTable($schema, 'businesses', static fn (TableBlueprint $table) => $table
            ->dropColumn('lead_email'));
    }
}
