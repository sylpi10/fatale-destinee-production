<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261211182106 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ateliers: galleries of several images (carousel) instead of one image each; the existing ones are kept.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE workshop_gallery (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(150) NOT NULL, author VARCHAR(150) DEFAULT NULL, place VARCHAR(150) DEFAULT NULL, images JSON DEFAULT \'[]\' NOT NULL, position INT NOT NULL, workshop_id INT NOT NULL, INDEX IDX_5646A2D1FDCE57C (workshop_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE workshop_gallery ADD CONSTRAINT FK_5646A2D1FDCE57C FOREIGN KEY (workshop_id) REFERENCES workshop (id) ON DELETE CASCADE');
        $this->addSql('INSERT INTO workshop_gallery (id, title, author, place, images, position, workshop_id) SELECT id, title, author, place, JSON_ARRAY(image), position, workshop_id FROM workshop_gallery_item');
        $this->addSql('ALTER TABLE workshop_gallery_item DROP FOREIGN KEY `FK_1D5D3E6E1FDCE57C`');
        $this->addSql('DROP TABLE workshop_gallery_item');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE workshop_gallery_item (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(150) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, author VARCHAR(150) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, place VARCHAR(150) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, image VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, position INT NOT NULL, workshop_id INT NOT NULL, INDEX IDX_1D5D3E6E1FDCE57C (workshop_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE workshop_gallery_item ADD CONSTRAINT `FK_1D5D3E6E1FDCE57C` FOREIGN KEY (workshop_id) REFERENCES workshop (id) ON DELETE CASCADE');
        // Only the first image of each gallery fits the old table.
        $this->addSql("INSERT INTO workshop_gallery_item (id, title, author, place, image, position, workshop_id) SELECT id, title, author, place, JSON_UNQUOTE(JSON_EXTRACT(images, '$[0]')), position, workshop_id FROM workshop_gallery WHERE JSON_LENGTH(images) > 0");
        $this->addSql('ALTER TABLE workshop_gallery DROP FOREIGN KEY FK_5646A2D1FDCE57C');
        $this->addSql('DROP TABLE workshop_gallery');
    }
}
