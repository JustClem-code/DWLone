<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261214161357 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE delivery_person ADD delivery_van_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE delivery_person ADD road_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE delivery_person ADD CONSTRAINT FK_2ACD28F89403741E FOREIGN KEY (delivery_van_id) REFERENCES delivery_van (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE delivery_person ADD CONSTRAINT FK_2ACD28F8962F8178 FOREIGN KEY (road_id) REFERENCES road (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_2ACD28F89403741E ON delivery_person (delivery_van_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_2ACD28F8962F8178 ON delivery_person (road_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SCHEMA public');
        $this->addSql('ALTER TABLE delivery_person DROP CONSTRAINT FK_2ACD28F89403741E');
        $this->addSql('ALTER TABLE delivery_person DROP CONSTRAINT FK_2ACD28F8962F8178');
        $this->addSql('DROP INDEX UNIQ_2ACD28F89403741E');
        $this->addSql('DROP INDEX UNIQ_2ACD28F8962F8178');
        $this->addSql('ALTER TABLE delivery_person DROP delivery_van_id');
        $this->addSql('ALTER TABLE delivery_person DROP road_id');
    }
}
