<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\Schema;

/**
 * Where each enquiry came from: "source", required text. Enquiries from the
 * public Make An Enquiry form are "form/site", and so are all the existing
 * ones (every enquiry so far came from that form).
 *
 * The column gets a constant default so it can be added, required, in place
 * on a table with rows. On SQLite the usual nullable → fill → required steps
 * would rebuild "enquiries", and the DROP inside that rebuild would
 * cascade-delete the rows pointing at it (status history, notes, sent
 * emails). The UPDATE then fills existing rows explicitly, so the backfill
 * doesn't depend on how a database applies the default.
 */
final class AddSourceToEnquiries extends SchemaMigration
{
    private const string ENQUIRY_FORM = 'form/site';

    public function getDescription(): string
    {
        return 'Add source to enquiries; existing enquiries are "form/site".';
    }

    public function up(Schema $schema): void
    {
        $this->alterTable($schema, 'enquiries', static fn (TableBlueprint $table) => $table
            ->text('source', default: self::ENQUIRY_FORM));

        $this->addSql('UPDATE enquiries SET source = ?', [self::ENQUIRY_FORM]);
    }

    public function down(Schema $schema): void
    {
        $this->alterTable($schema, 'enquiries', static fn (TableBlueprint $table) => $table
            ->dropColumn('source'));
    }
}
