<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\ForeignKeyConstraint\ReferentialAction;
use Doctrine\DBAL\Schema\Schema;

/**
 * "profiles": what the user settings popup shows. Its own UUID v4 id, and
 * user_id: a unique foreign key to users.id (one profile per user, deleted
 * with them). name, phone_number and business are nullable; portal_access
 * and role are foreign keys to portals and roles.
 *
 * Existing users get a profile copied from their first portal permission.
 */
final class CreateProfilesTable extends SchemaMigration
{
    public function getDescription(): string
    {
        return 'Create profiles (one per user, by user_id) and fill them from user_permissions.';
    }

    public function up(Schema $schema): void
    {
        $this->createTable('profiles', static fn (TableBlueprint $table) => $table
            ->uuidId()
            ->foreignUuid(
                'user_id',
                references: 'users',
                constraintName: 'FK_8B308530A76ED395',
                indexName: 'UNIQ_8B308530A76ED395',
                unique: true,
            )
            ->string('name', nullable: true)
            ->string('phone_number', nullable: true)
            ->foreignId(
                'portal_access',
                references: 'portals',
                constraintName: 'FK_8B30853018C03415',
                indexName: 'IDX_8B30853018C03415',
                onDelete: ReferentialAction::RESTRICT,
            )
            ->foreignId(
                'role',
                references: 'roles',
                constraintName: 'FK_8B30853057698A6A',
                indexName: 'IDX_8B30853057698A6A',
                onDelete: ReferentialAction::RESTRICT,
            )
            ->foreignUuid(
                'business',
                references: 'businesses',
                constraintName: 'FK_8B3085308D36E38',
                indexName: 'IDX_8B3085308D36E38',
                onDelete: ReferentialAction::RESTRICT,
                nullable: true,
            )
            ->createdAt());

        // One profile per user, from the permission with the lowest portal id
        // (the portal they land on). Each needs a new UUID v4, which plain SQL
        // can't make portably, so the rows are read here and inserted one by
        // one with bound parameters.
        $rows = $this->connection->fetchAllAssociative(
            'SELECT p.user_id, p.portal_id, p.role_id, p.business_id, u.created_at '
            . 'FROM user_permissions p JOIN users u ON u.id = p.user_id '
            . 'WHERE p.portal_id = (SELECT MIN(p2.portal_id) FROM user_permissions p2 WHERE p2.user_id = p.user_id)',
        );

        foreach ($rows as $row) {
            $this->addSql(
                'INSERT INTO profiles (id, user_id, name, phone_number, portal_access, role, business, created_at) '
                . 'VALUES (?, ?, NULL, NULL, ?, ?, ?, ?)',
                [
                    self::uuidV4(),
                    $row['user_id'],
                    $row['portal_id'],
                    $row['role_id'],
                    $row['business_id'],
                    $row['created_at'],
                ],
            );
        }
    }

    public function down(Schema $schema): void
    {
        $this->dropTable($schema, 'profiles');
    }

    /**
     * A random (version 4) UUID. Written out here rather than using the app's
     * generator: a migration must keep doing exactly what it did when written.
     */
    private static function uuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
