<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use App\Entity\SiteImages;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261211154319 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Presentation text of the home page, editable in the admin.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE site_images ADD home_intro LONGTEXT DEFAULT NULL');
        // The row already there gets the text of the brief, as a new row would.
        $this->addSql('UPDATE site_images SET home_intro = ?', [SiteImages::DEFAULT_HOME_INTRO]);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE site_images DROP home_intro');
    }
}
