<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261215160517 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE delivery_van ADD deliverycompany_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE delivery_van ADD CONSTRAINT FK_5E7EB0ED9E62F759 FOREIGN KEY (deliverycompany_id) REFERENCES delivery_company (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_5E7EB0ED9E62F759 ON delivery_van (deliverycompany_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SCHEMA public');
        $this->addSql('ALTER TABLE delivery_van DROP CONSTRAINT FK_5E7EB0ED9E62F759');
        $this->addSql('DROP INDEX UNIQ_5E7EB0ED9E62F759');
        $this->addSql('ALTER TABLE delivery_van DROP deliverycompany_id');
    }
}
