<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261216161215 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE delivery_van ADD delivery_company_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE delivery_van ADD CONSTRAINT FK_5E7EB0ED89DE8DF2 FOREIGN KEY (delivery_company_id) REFERENCES delivery_company (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX IDX_5E7EB0ED89DE8DF2 ON delivery_van (delivery_company_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SCHEMA public');
        $this->addSql('ALTER TABLE delivery_van DROP CONSTRAINT FK_5E7EB0ED89DE8DF2');
        $this->addSql('DROP INDEX IDX_5E7EB0ED89DE8DF2');
        $this->addSql('ALTER TABLE delivery_van DROP delivery_company_id');
    }
}
