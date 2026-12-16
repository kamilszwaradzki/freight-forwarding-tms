<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261216084014 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE cargo_items (id UUID NOT NULL, packaging_type VARCHAR(20) NOT NULL, quantity INT NOT NULL, weight_kg INT NOT NULL, description VARCHAR(255) DEFAULT NULL, customer_order_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_3FF5F414A15A2E17 ON cargo_items (customer_order_id)');
        $this->addSql('CREATE TABLE customer_orders (organization_id UUID NOT NULL, customer_id UUID NOT NULL, trailer_type VARCHAR(20) NOT NULL, customer_reference VARCHAR(50) DEFAULT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_customer_orders_organization_id ON customer_orders (organization_id)');
        $this->addSql('CREATE TABLE route_stops (position INT NOT NULL, id UUID NOT NULL, stop_type VARCHAR(20) NOT NULL, address_street VARCHAR(255) DEFAULT NULL, address_postal_code VARCHAR(10) NOT NULL, address_city VARCHAR(255) NOT NULL, address_country_code VARCHAR(2) NOT NULL, time_window_from TIMESTAMP(0) WITH TIME ZONE NOT NULL, time_window_to TIMESTAMP(0) WITH TIME ZONE NOT NULL, customer_order_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_A4CABD0AA15A2E17 ON route_stops (customer_order_id)');
        $this->addSql('ALTER TABLE cargo_items ADD CONSTRAINT FK_3FF5F414A15A2E17 FOREIGN KEY (customer_order_id) REFERENCES customer_orders (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE route_stops ADD CONSTRAINT FK_A4CABD0AA15A2E17 FOREIGN KEY (customer_order_id) REFERENCES customer_orders (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE cargo_items DROP CONSTRAINT FK_3FF5F414A15A2E17');
        $this->addSql('ALTER TABLE route_stops DROP CONSTRAINT FK_A4CABD0AA15A2E17');
        $this->addSql('DROP TABLE cargo_items');
        $this->addSql('DROP TABLE customer_orders');
        $this->addSql('DROP TABLE route_stops');
    }
}
