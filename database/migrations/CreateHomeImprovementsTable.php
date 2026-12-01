<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\Schema;

/**
 * The home improvements an enquiry can be for, and a business can specialise
 * in (its type). Seeded with fixed ids.
 */
final class CreateHomeImprovementsTable extends SchemaMigration
{
    /**
     * Literal values: a migration must keep doing exactly what it did when
     * written.
     */
    private const array IMPROVEMENTS = [
        1 => 'Solar',
        2 => 'Boiler',
        3 => 'Air Conditioning',
        4 => 'Conservatory',
        5 => 'Bathroom',
        6 => 'Kitchen',
        7 => 'General',
    ];

    public function getDescription(): string
    {
        return 'Create home_improvements (Solar, Boiler, Air Conditioning, Conservatory, Bathroom, Kitchen, General).';
    }

    public function up(Schema $schema): void
    {
        $this->createTable('home_improvements', static fn (TableBlueprint $table) => $table
            ->id()
            ->string('improvement'));

        foreach (self::IMPROVEMENTS as $id => $name) {
            $this->addSql('INSERT INTO home_improvements (id, improvement) VALUES (?, ?)', [$id, $name]);
        }
    }

    public function down(Schema $schema): void
    {
        $this->dropTable($schema, 'home_improvements');
    }
}
