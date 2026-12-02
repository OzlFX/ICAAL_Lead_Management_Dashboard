<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use App\Doctrine\Migrations\TableBlueprint;
use Doctrine\DBAL\Schema\ForeignKeyConstraint\ReferentialAction;
use Doctrine\DBAL\Schema\Schema;

/**
 * Enquiries now point at a customer, a status and (once allocated) a
 * business:
 *
 * - customer_id → customers (replaces the name column; email and phone are
 *   dropped, they live on the customer);
 * - status_id → lead_statuses (existing enquiries start Unallocated);
 * - business_id → businesses, nullable (the business Management allocates
 *   the lead to).
 *
 * Existing enquiries each get a customer made from their name, email and
 * phone. Steps: add the new columns as nullable → fill them → make them
 * required and drop the old columns. Nothing references "enquiries", so the
 * SQLite table rebuilds are safe.
 */
final class MoveEnquiryContactsToCustomers extends SchemaMigration
{
    private const int UNALLOCATED = 1;

    public function getDescription(): string
    {
        return 'Move enquiry contact details into customers (customer_id); add status_id and business_id.';
    }

    public function up(Schema $schema): void
    {
        $this->alterTable($schema, 'enquiries', static fn (TableBlueprint $table) => $table
            ->foreignUuid(
                'customer_id',
                references: 'customers',
                constraintName: 'FK_E7F817C19395C3F3',
                indexName: 'IDX_E7F817C19395C3F3',
                onDelete: ReferentialAction::RESTRICT,
                nullable: true,
            )
            ->foreignId(
                'status_id',
                references: 'lead_statuses',
                constraintName: 'FK_E7F817C16BF700BD',
                indexName: 'IDX_E7F817C16BF700BD',
                onDelete: ReferentialAction::RESTRICT,
                nullable: true,
            )
            ->foreignUuid(
                'business_id',
                references: 'businesses',
                constraintName: 'FK_E7F817C1A89DB457',
                indexName: 'IDX_E7F817C1A89DB457',
                onDelete: ReferentialAction::RESTRICT,
                nullable: true,
            ));

        // One customer per existing enquiry. Each needs a new UUID v4, which
        // plain SQL can't make portably, so rows are read here and written
        // one by one with bound parameters.
        foreach ($this->connection->fetchAllAssociative('SELECT id, name, email, phone FROM enquiries') as $row) {
            $customerId = self::uuidV4();

            $this->addSql(
                'INSERT INTO customers (id, name, email, phone, address, postcode) VALUES (?, ?, ?, ?, NULL, NULL)',
                [$customerId, $row['name'], $row['email'], $row['phone']],
            );
            $this->addSql(
                'UPDATE enquiries SET customer_id = ?, status_id = ? WHERE id = ?',
                [$customerId, self::UNALLOCATED, $row['id']],
            );
        }

        $this->alterTable($schema, 'enquiries', static fn (TableBlueprint $table) => $table
            ->required('customer_id', 'status_id')
            ->dropColumn('name', 'email', 'phone'));
    }

    /**
     * Puts the contact details back on enquiries. The customers themselves
     * are dropped by CreateCustomersTable's down().
     */
    public function down(Schema $schema): void
    {
        $this->alterTable($schema, 'enquiries', static fn (TableBlueprint $table) => $table
            ->string('name', nullable: true)
            ->string('email', nullable: true)
            ->string('phone', nullable: true));

        $this->addSql(
            'UPDATE enquiries SET '
            . 'name = (SELECT c.name FROM customers c WHERE c.id = enquiries.customer_id), '
            . 'email = (SELECT c.email FROM customers c WHERE c.id = enquiries.customer_id), '
            . 'phone = (SELECT c.phone FROM customers c WHERE c.id = enquiries.customer_id)',
        );

        $this->alterTable($schema, 'enquiries', static fn (TableBlueprint $table) => $table
            ->required('name', 'email', 'phone')
            ->dropForeignKey('FK_E7F817C19395C3F3')
            ->dropForeignKey('FK_E7F817C16BF700BD')
            ->dropForeignKey('FK_E7F817C1A89DB457')
            ->dropIndex('IDX_E7F817C19395C3F3')
            ->dropIndex('IDX_E7F817C16BF700BD')
            ->dropIndex('IDX_E7F817C1A89DB457')
            ->dropColumn('customer_id', 'status_id', 'business_id'));
    }

    /**
     * A random (version 4) UUID, written out here rather than using the
     * app's generator: a migration must keep doing what it did when written.
     */
    private static function uuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
