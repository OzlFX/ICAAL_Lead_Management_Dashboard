<?php

declare(strict_types=1);

namespace Database\Migrations;

use App\Doctrine\Migrations\SchemaMigration;
use Doctrine\DBAL\Schema\Schema;

/**
 * One customer per email address, stored in lower case.
 *
 * Until now every enquiry made its own customer, so the same person could
 * be several customers. For each email (trimmed, lower case) this keeps the
 * customer of the newest enquiry (their latest details), moves every other
 * enquiry with that email to it, and deletes the customers left with none.
 * Every remaining email is then stored trimmed and in lower case.
 *
 * Data only: no table changes. Rows are read here and written with bound
 * parameters, lower-casing in PHP (mb_strtolower) so the result matches what
 * the app stores, whatever the database's LOWER() does with non-ASCII.
 *
 * down() changes nothing: the merged customers and the emails' original
 * case can't be told apart any more.
 */
final class MergeCustomersByEmail extends SchemaMigration
{
    public function getDescription(): string
    {
        return 'Store customer emails in lower case and merge customers that share an email.';
    }

    public function up(Schema $schema): void
    {
        // Each customer with the time of their newest enquiry (NULL if none).
        $rows = $this->connection->fetchAllAssociative(
            'SELECT c.id, c.email, MAX(e.created_at) AS latest '
            . 'FROM customers c LEFT JOIN enquiries e ON e.customer_id = c.id '
            . 'GROUP BY c.id, c.email',
        );

        /** @var array<string, list<array{id: string, email: string, latest: ?string}>> $byEmail */
        $byEmail = [];

        foreach ($rows as $row) {
            $byEmail[mb_strtolower(trim((string) $row['email']))][] = [
                'id' => (string) $row['id'],
                'email' => (string) $row['email'],
                'latest' => $row['latest'] === null ? null : (string) $row['latest'],
            ];
        }

        foreach ($byEmail as $email => $customers) {
            // Newest enquiry first; ties (and customers with none) by id, so it's repeatable.
            usort($customers, static fn (array $a, array $b): int => [$b['latest'] ?? '', $a['id']] <=> [$a['latest'] ?? '', $b['id']]);
            $kept = array_shift($customers);

            foreach ($customers as $duplicate) {
                $this->addSql('UPDATE enquiries SET customer_id = ? WHERE customer_id = ?', [$kept['id'], $duplicate['id']]);
                $this->addSql('DELETE FROM customers WHERE id = ?', [$duplicate['id']]);
            }

            if ($kept['email'] !== $email) {
                $this->addSql('UPDATE customers SET email = ? WHERE id = ?', [$email, $kept['id']]);
            }
        }
    }

    public function down(Schema $schema): void
    {
        // Nothing to undo: see the class description.
    }
}
