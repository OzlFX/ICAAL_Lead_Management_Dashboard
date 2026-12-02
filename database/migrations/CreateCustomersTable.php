<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\Schema;

/**
 * Customers: the person behind each enquiry. address and postcode are
 * nullable because enquiries sent before the form asked for them have none.
 */
final class CreateCustomersTable extends SchemaMigration
{
    public function getDescription(): string
    {
        return 'Create customers (name, email, phone, address, postcode).';
    }

    public function up(Schema $schema): void
    {
        $this->createTable('customers', static fn (TableBlueprint $table) => $table
            ->uuidId()
            ->string('name')
            ->string('email')
            ->string('phone')
            ->text('address', nullable: true)
            ->string('postcode', nullable: true));
    }

    public function down(Schema $schema): void
    {
        $this->dropTable($schema, 'customers');
    }
}
