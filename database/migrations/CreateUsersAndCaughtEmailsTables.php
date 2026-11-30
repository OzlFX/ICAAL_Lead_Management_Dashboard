<?php

declare(strict_types=1);

namespace Database\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Initial schema.
 */
final class CreateUsersAndCaughtEmailsTables extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create users and caught_emails tables.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE caught_emails (
                from_address VARCHAR(255) NOT NULL,
                from_name VARCHAR(255) DEFAULT NULL,
                recipients CLOB NOT NULL,
                subject VARCHAR(998) NOT NULL,
                text_body CLOB NOT NULL,
                html_body CLOB DEFAULT NULL,
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                created_at DATETIME NOT NULL
            )
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE users (
                name VARCHAR(255) NOT NULL,
                email VARCHAR(255) NOT NULL,
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX uniq_users_email ON users (email)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE caught_emails');
        $this->addSql('DROP TABLE users');
    }
}
