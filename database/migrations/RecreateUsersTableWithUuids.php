<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\Schema;

/**
 * Replaces "users" with a new table: UUID ids, no name or type (portal access
 * moves to user_permissions), and soft deletes (deleted, deleted_at).
 * "deleted" is a required boolean defaulting to false (0); updated_at and
 * deleted_at are NULL by default. created_at is set on insert, updated_at on
 * every later change.
 *
 * DELETES EVERY EXISTING USER and their password reset tokens; there is no
 * mapping from the old integer ids and user types to the new structure.
 * Create accounts again afterwards with `php artisan users:create`.
 *
 * password_reset_tokens points at users, so it is dropped first and
 * recreated last with a UUID user_id.
 */
final class RecreateUsersTableWithUuids extends SchemaMigration
{
    public function getDescription(): string
    {
        return 'Drop and recreate users with UUID ids and soft deletes (existing users are deleted).';
    }

    public function up(Schema $schema): void
    {
        $this->dropTable($schema, 'password_reset_tokens');
        $this->dropTable($schema, 'users');

        $this->createTable('users', static fn (TableBlueprint $table) => $table
            ->uuidId()
            ->string('email')
            ->string('password')
            ->createdAt()
            ->updatedAt(nullable: true)
            ->boolean('deleted', default: false)
            ->dateTime('deleted_at', nullable: true)
            ->unique('uniq_users_email', 'email'));

        $this->createPasswordResetTokens(
            static fn (TableBlueprint $table) => $table->foreignUuid(
                'user_id',
                references: 'users',
                constraintName: 'FK_3967A216A76ED395',
                indexName: 'IDX_3967A216A76ED395',
            ),
        );
    }

    /**
     * Restores the previous structure (integer ids, name, type). The users
     * themselves can't be restored.
     */
    public function down(Schema $schema): void
    {
        $this->dropTable($schema, 'password_reset_tokens');
        $this->dropTable($schema, 'users');

        $this->createTable('users', static fn (TableBlueprint $table) => $table
            ->id()
            ->string('name')
            ->string('email')
            ->createdAt()
            ->updatedAt()
            ->string('password')
            ->string('type', length: 20)
            ->unique('uniq_users_email', 'email'));

        $this->createPasswordResetTokens(
            static fn (TableBlueprint $table) => $table->foreignId(
                'user_id',
                references: 'users',
                constraintName: 'FK_3967A216A76ED395',
                indexName: 'IDX_3967A216A76ED395',
            ),
        );
    }

    /**
     * The same table both ways round; only the user_id column type differs.
     *
     * @param callable(TableBlueprint): TableBlueprint $userId
     */
    private function createPasswordResetTokens(callable $userId): void
    {
        $this->createTable('password_reset_tokens', static fn (TableBlueprint $table) => $userId($table->id())
            ->string('token_hash', length: 64)
            ->dateTime('expires_at')
            ->createdAt()
            ->unique('uniq_password_reset_tokens_hash', 'token_hash'));
    }
}
