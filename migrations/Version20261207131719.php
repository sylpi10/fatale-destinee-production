<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207131719 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Partners of the shows: logo and name';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE show_partner (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(150) NOT NULL, logo VARCHAR(255) NOT NULL, position INT NOT NULL, show_id INT NOT NULL, INDEX IDX_567913F5D0C1FC64 (show_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE show_partner ADD CONSTRAINT FK_567913F5D0C1FC64 FOREIGN KEY (show_id) REFERENCES theater_show (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE show_partner DROP FOREIGN KEY FK_567913F5D0C1FC64');
        $this->addSql('DROP TABLE show_partner');
    }
}
