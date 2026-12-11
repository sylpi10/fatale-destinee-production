<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261211155350 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ateliers gallery; logo sounds; no more image on the Compagnie and Ateliers pages.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE workshop_gallery_item (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(150) NOT NULL, author VARCHAR(150) DEFAULT NULL, place VARCHAR(150) DEFAULT NULL, image VARCHAR(255) NOT NULL, position INT NOT NULL, workshop_id INT NOT NULL, INDEX IDX_1D5D3E6E1FDCE57C (workshop_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE workshop_gallery_item ADD CONSTRAINT FK_1D5D3E6E1FDCE57C FOREIGN KEY (workshop_id) REFERENCES workshop (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE company DROP image, DROP image_alt');
        $this->addSql('ALTER TABLE site_images ADD logo_sound1 VARCHAR(255) DEFAULT NULL, ADD logo_sound2 VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE workshop DROP image, DROP image_alt');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE workshop_gallery_item DROP FOREIGN KEY FK_1D5D3E6E1FDCE57C');
        $this->addSql('DROP TABLE workshop_gallery_item');
        $this->addSql('ALTER TABLE company ADD image VARCHAR(255) DEFAULT NULL, ADD image_alt VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE site_images DROP logo_sound1, DROP logo_sound2');
        $this->addSql('ALTER TABLE workshop ADD image VARCHAR(255) DEFAULT NULL, ADD image_alt VARCHAR(255) DEFAULT NULL');
    }
}
