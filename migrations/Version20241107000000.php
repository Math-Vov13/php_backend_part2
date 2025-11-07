<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20241107000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Initial migration - Create all tables for F1 infractions API';
    }

    public function up(Schema $schema): void
    {
        // User table
        $this->addSql('CREATE TABLE `user` (
            id INT AUTO_INCREMENT NOT NULL,
            username VARCHAR(180) NOT NULL,
            roles JSON NOT NULL,
            password VARCHAR(255) NOT NULL,
            UNIQUE INDEX UNIQ_8D93D649F85E0677 (username),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Moteur table
        $this->addSql('CREATE TABLE moteur (
            id INT AUTO_INCREMENT NOT NULL,
            marque VARCHAR(100) NOT NULL,
            UNIQUE INDEX UNIQ_36005C6A5A6F91CE (marque),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Ecurie table
        $this->addSql('CREATE TABLE ecurie (
            id INT AUTO_INCREMENT NOT NULL,
            moteur_id INT NOT NULL,
            nom VARCHAR(100) NOT NULL,
            UNIQUE INDEX UNIQ_6983C8616C6E55B5 (nom),
            INDEX IDX_6983C861405509D1 (moteur_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Pilote table
        $this->addSql('CREATE TABLE pilote (
            id INT AUTO_INCREMENT NOT NULL,
            ecurie_id INT NOT NULL,
            prenom VARCHAR(100) NOT NULL,
            nom VARCHAR(100) NOT NULL,
            points_licence INT NOT NULL,
            date_debut_f1 DATE NOT NULL,
            statut VARCHAR(20) NOT NULL,
            INDEX IDX_54EC5EA4C70E9C27 (ecurie_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Infraction table
        $this->addSql('CREATE TABLE infraction (
            id INT AUTO_INCREMENT NOT NULL,
            pilote_id INT DEFAULT NULL,
            ecurie_id INT DEFAULT NULL,
            type VARCHAR(20) NOT NULL,
            points INT DEFAULT NULL,
            montant NUMERIC(10, 2) DEFAULT NULL,
            nom_course VARCHAR(255) NOT NULL,
            description LONGTEXT NOT NULL,
            date_infraction DATETIME NOT NULL,
            INDEX IDX_2D47347F7389001 (pilote_id),
            INDEX IDX_2D47347C70E9C27 (ecurie_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Foreign keys
        $this->addSql('ALTER TABLE ecurie ADD CONSTRAINT FK_6983C861405509D1 FOREIGN KEY (moteur_id) REFERENCES moteur (id)');
        $this->addSql('ALTER TABLE pilote ADD CONSTRAINT FK_54EC5EA4C70E9C27 FOREIGN KEY (ecurie_id) REFERENCES ecurie (id)');
        $this->addSql('ALTER TABLE infraction ADD CONSTRAINT FK_2D47347F7389001 FOREIGN KEY (pilote_id) REFERENCES pilote (id)');
        $this->addSql('ALTER TABLE infraction ADD CONSTRAINT FK_2D47347C70E9C27 FOREIGN KEY (ecurie_id) REFERENCES ecurie (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ecurie DROP FOREIGN KEY FK_6983C861405509D1');
        $this->addSql('ALTER TABLE pilote DROP FOREIGN KEY FK_54EC5EA4C70E9C27');
        $this->addSql('ALTER TABLE infraction DROP FOREIGN KEY FK_2D47347F7389001');
        $this->addSql('ALTER TABLE infraction DROP FOREIGN KEY FK_2D47347C70E9C27');
        $this->addSql('DROP TABLE `user`');
        $this->addSql('DROP TABLE moteur');
        $this->addSql('DROP TABLE ecurie');
        $this->addSql('DROP TABLE pilote');
        $this->addSql('DROP TABLE infraction');
    }
}
