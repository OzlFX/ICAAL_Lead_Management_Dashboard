<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\Schema;

/**
 * Businesses can be archived from the Businesses page ("Delete"): archived
 * (required boolean, default false) and archived_at (NULL until then). Both
 * are added in place, with no rebuild of "businesses" (which user
 * permissions, profiles, leads, history, notes and sent emails point at).
 * Every existing business starts active.
 */
final class AddArchivedToBusinesses extends SchemaMigration
{
    public function getDescription(): string
    {
        return 'Add archived and archived_at to businesses.';
    }

    public function up(Schema $schema): void
    {
        $this->alterTable($schema, 'businesses', static fn (TableBlueprint $table) => $table
            ->boolean('archived', default: false)
            ->dateTime('archived_at', nullable: true));
    }

    public function down(Schema $schema): void
    {
        $this->alterTable($schema, 'businesses', static fn (TableBlueprint $table) => $table
            ->dropColumn('archived')
            ->dropColumn('archived_at'));
    }
}
