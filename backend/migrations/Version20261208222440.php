<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208222440 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create organizations and users tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE organizations (name VARCHAR(255) NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE users (organization_id UUID NOT NULL, password_hash VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL, id UUID NOT NULL, email VARCHAR(254) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_users_organization_id ON users (organization_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_users_email ON users (email)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE users');
        $this->addSql('DROP TABLE organizations');
    }
}
