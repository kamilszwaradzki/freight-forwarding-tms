<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261210222731 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create customers and customer_contacts tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE customer_contacts (name VARCHAR(255) NOT NULL, phone VARCHAR(32) DEFAULT NULL, id UUID NOT NULL, email VARCHAR(254) NOT NULL, customer_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_1F85565C9395C3F3 ON customer_contacts (customer_id)');
        $this->addSql('CREATE TABLE customers (organization_id UUID NOT NULL, name VARCHAR(255) NOT NULL, vat_id VARCHAR(20) DEFAULT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_customers_organization_id ON customers (organization_id)');
        $this->addSql('ALTER TABLE customer_contacts ADD CONSTRAINT FK_1F85565C9395C3F3 FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE customer_contacts DROP CONSTRAINT FK_1F85565C9395C3F3');
        $this->addSql('DROP TABLE customer_contacts');
        $this->addSql('DROP TABLE customers');
    }
}
