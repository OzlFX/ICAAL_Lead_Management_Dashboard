<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\Schema;

/**
 * When a note was last edited by its author (NULL until then), so the
 * details popup can mark it "edited". Nullable and added in place, so SQLite
 * doesn't rebuild "lead_notes" (nothing references it anyway).
 */
final class AddUpdatedAtToLeadNotes extends SchemaMigration
{
    public function getDescription(): string
    {
        return 'Add updated_at to lead_notes.';
    }

    public function up(Schema $schema): void
    {
        $this->alterTable($schema, 'lead_notes', static fn (TableBlueprint $table) => $table
            ->updatedAt(nullable: true));
    }

    public function down(Schema $schema): void
    {
        $this->alterTable($schema, 'lead_notes', static fn (TableBlueprint $table) => $table
            ->dropColumn('updated_at'));
    }
}
