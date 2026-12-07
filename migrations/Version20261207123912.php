<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207123912 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ateliers page edited in the admin, filled with the text of the previous static page';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE workshop (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(150) NOT NULL, subtitle VARCHAR(150) DEFAULT NULL, text LONGTEXT DEFAULT NULL, image VARCHAR(255) DEFAULT NULL, image_alt VARCHAR(255) DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');

        // The text that was hard-coded in templates/workshop/index.html.twig; no image: the page falls back to images/atelier.webp.
        $this->addSql('INSERT INTO workshop (title, subtitle, text) VALUES (?, ?, ?)', [
            'Les ateliers',
            'du Maréchal Fraîcheur',
            "Organisés par la Compagnie Domovoi, les ateliers se déroulent en deux groupes distincts : le mardi de 20h à 22h, salle des Arceaux, 14 bis rue Saint-Louis, et le jeudi de 19h30 à 21h30, 16 rue Dom Vaissette.\n\n"
            ."Travail du lâcher-prise, de l'improvisation, du corps, de l'espace, du rythme dans une première partie de l'année. Travail du texte dans un second temps et mise en scène d'un spectacle à partir de janvier. Plusieurs représentations en juin.\n\n"
            ."400 € l'année, paiement en plusieurs fois possible.",
        ]);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE workshop');
    }
}
