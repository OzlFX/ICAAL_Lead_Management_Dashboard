<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\Schema;

/**
 * Lets the local mail catcher keep an email's Reply-To address (lead emails
 * reply to the business), so the /inbox page can show it.
 */
final class AddReplyToToCaughtEmails extends SchemaMigration
{
    public function getDescription(): string
    {
        return 'Add reply_to_address and reply_to_name to caught_emails.';
    }

    public function up(Schema $schema): void
    {
        $this->alterTable($schema, 'caught_emails', static fn (TableBlueprint $table) => $table
            ->string('reply_to_address', nullable: true)
            ->string('reply_to_name', nullable: true));
    }

    public function down(Schema $schema): void
    {
        $this->alterTable($schema, 'caught_emails', static fn (TableBlueprint $table) => $table
            ->dropColumn('reply_to_address', 'reply_to_name'));
    }
}
