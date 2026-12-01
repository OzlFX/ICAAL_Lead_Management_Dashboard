<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\Schema;

/**
 * Initial schema: users and the local mail catcher's caught emails.
 */
final class CreateUsersAndCaughtEmailsTables extends SchemaMigration
{
    public function getDescription(): string
    {
        return 'Create users and caught_emails tables.';
    }

    public function up(Schema $schema): void
    {
        $this->createTable('users', static fn (TableBlueprint $table) => $table
            ->id()
            ->string('name')
            ->string('email')
            ->createdAt()
            ->updatedAt()
            ->unique('uniq_users_email', 'email'));

        $this->createTable('caught_emails', static fn (TableBlueprint $table) => $table
            ->id()
            ->string('from_address')
            ->string('from_name', nullable: true)
            ->json('recipients')
            ->string('subject', length: 998)
            ->text('text_body')
            ->text('html_body', nullable: true)
            ->createdAt());
    }

    public function down(Schema $schema): void
    {
        $this->dropTable($schema, 'caught_emails');
        $this->dropTable($schema, 'users');
    }
}
