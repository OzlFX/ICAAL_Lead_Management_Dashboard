<?php

declare(strict_types=1);

namespace Database\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Authentication: password + user type on users, and password reset tokens.
 *
 * SQLite cannot ADD a NOT NULL column without a default, so "users" is
 * rebuilt. Any existing rows get an empty password (they cannot sign in until
 * they use "forgot password") and the "client" type.
 */
final class AddUserAuthentication extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add password and type to users; create password_reset_tokens.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TEMPORARY TABLE __temp__users AS SELECT id, name, email, created_at, updated_at FROM users');
        $this->addSql('DROP TABLE users');
        $this->addSql(<<<'SQL'
            CREATE TABLE users (
                name VARCHAR(255) NOT NULL,
                email VARCHAR(255) NOT NULL,
                password VARCHAR(255) NOT NULL,
                type VARCHAR(20) NOT NULL,
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )
        SQL);
        $this->addSql(<<<'SQL'
            INSERT INTO users (id, name, email, password, type, created_at, updated_at)
            SELECT id, name, email, '', 'client', created_at, updated_at FROM __temp__users
        SQL);
        $this->addSql('DROP TABLE __temp__users');
        $this->addSql('CREATE UNIQUE INDEX uniq_users_email ON users (email)');

        $this->addSql(<<<'SQL'
            CREATE TABLE password_reset_tokens (
                token_hash VARCHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                created_at DATETIME NOT NULL,
                user_id INTEGER NOT NULL,
                CONSTRAINT FK_3967A216A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)
                    ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX uniq_password_reset_tokens_hash ON password_reset_tokens (token_hash)');
        $this->addSql('CREATE INDEX IDX_3967A216A76ED395 ON password_reset_tokens (user_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE password_reset_tokens');
        $this->addSql('CREATE TEMPORARY TABLE __temp__users AS SELECT id, name, email, created_at, updated_at FROM users');
        $this->addSql('DROP TABLE users');
        $this->addSql(<<<'SQL'
            CREATE TABLE users (
                name VARCHAR(255) NOT NULL,
                email VARCHAR(255) NOT NULL,
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )
        SQL);
        $this->addSql(<<<'SQL'
            INSERT INTO users (id, name, email, created_at, updated_at)
            SELECT id, name, email, created_at, updated_at FROM __temp__users
        SQL);
        $this->addSql('DROP TABLE __temp__users');
        $this->addSql('CREATE UNIQUE INDEX uniq_users_email ON users (email)');
    }
}
