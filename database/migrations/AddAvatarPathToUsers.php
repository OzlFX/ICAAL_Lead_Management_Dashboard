<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\Schema;

/**
 * Where a user's profile picture is kept in file storage. Nullable and added
 * in place: on SQLite a plain nullable column doesn't rebuild "users".
 */
final class AddAvatarPathToUsers extends SchemaMigration
{
    public function getDescription(): string
    {
        return 'Add avatar_path to users.';
    }

    public function up(Schema $schema): void
    {
        $this->alterTable($schema, 'users', static fn (TableBlueprint $table) => $table
            ->string('avatar_path', nullable: true));
    }

    public function down(Schema $schema): void
    {
        $this->alterTable($schema, 'users', static fn (TableBlueprint $table) => $table
            ->dropColumn('avatar_path'));
    }
}
