<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\Schema;

/**
 * Reference tables for portal access: "portals" and "roles", seeded with
 * fixed ids (App\Enums\PortalType and App\Enums\RoleType use the same ids).
 */
final class CreatePortalsAndRolesTables extends SchemaMigration
{
    /**
     * Literal values, not the enums: a migration must keep doing exactly what
     * it did when written, even if the enums change later.
     */
    private const array PORTALS = [
        1 => 'Management',
        2 => 'Installer',
    ];

    private const array ROLES = [
        1 => 'Super Admin',
        2 => 'Admin',
        3 => 'Staff',
    ];

    public function getDescription(): string
    {
        return 'Create portals (Management, Installer) and roles (Super Admin, Admin, Staff).';
    }

    public function up(Schema $schema): void
    {
        $this->createTable('portals', static fn (TableBlueprint $table) => $table
            ->id()
            ->string('portal_name'));

        $this->createTable('roles', static fn (TableBlueprint $table) => $table
            ->id()
            ->string('role_name'));

        foreach (self::PORTALS as $id => $name) {
            $this->addSql('INSERT INTO portals (id, portal_name) VALUES (?, ?)', [$id, $name]);
        }

        foreach (self::ROLES as $id => $name) {
            $this->addSql('INSERT INTO roles (id, role_name) VALUES (?, ?)', [$id, $name]);
        }
    }

    public function down(Schema $schema): void
    {
        $this->dropTable($schema, 'roles');
        $this->dropTable($schema, 'portals');
    }
}
