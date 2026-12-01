<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\Schema;

/**
 * Authentication: a password and user type on every user, plus password
 * reset tokens.
 *
 * The new user columns go in three portable steps (add nullable → fill
 * existing rows → make required), because no database can add a required
 * column to a table that already has rows. Existing users get an empty
 * password (they must use "forgot password") and the Client type.
 *
 * password_reset_tokens is created last: on SQLite, making the columns
 * required rebuilds "users", which must happen before anything references it.
 */
final class AddUserAuthentication extends SchemaMigration
{
    public function getDescription(): string
    {
        return 'Add password and type to users; create password_reset_tokens.';
    }

    public function up(Schema $schema): void
    {
        $this->alterTable($schema, 'users', static fn (TableBlueprint $table) => $table
            ->string('password', nullable: true)
            ->string('type', length: 20, nullable: true));

        // Literal values, not UserType::Client: a migration must keep doing
        // exactly what it did when written, even if the enum changes later.
        $this->addSql(
            'UPDATE users SET password = ?, type = ? WHERE password IS NULL OR type IS NULL',
            ['', 'client'],
        );

        $this->alterTable($schema, 'users', static fn (TableBlueprint $table) => $table
            ->required('password', 'type'));

        $this->createTable('password_reset_tokens', static fn (TableBlueprint $table) => $table
            ->id()
            ->foreignId(
                'user_id',
                references: 'users',
                constraintName: 'FK_3967A216A76ED395',
                indexName: 'IDX_3967A216A76ED395',
            )
            ->string('token_hash', length: 64)
            ->dateTime('expires_at')
            ->createdAt()
            ->unique('uniq_password_reset_tokens_hash', 'token_hash'));
    }

    public function down(Schema $schema): void
    {
        $this->dropTable($schema, 'password_reset_tokens');

        $this->alterTable($schema, 'users', static fn (TableBlueprint $table) => $table
            ->dropColumn('password', 'type'));
    }
}
