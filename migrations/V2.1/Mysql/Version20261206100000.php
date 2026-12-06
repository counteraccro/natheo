<?php

declare(strict_types=1);
/**
 * Migration v2.1 (MySQL / MariaDB) : contenus, révisions, requêtes SQL et modération gardés sans auteur à la suppression d'un utilisateur
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace DoctrineMigrations\V2_1\Mysql;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Équivalent MySQL / MariaDB de DoctrineMigrations\V2_1\Postgresql\Version20261206100000
 */
final class Version20261206100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Utilisateurs : auteur mis à NULL à la suppression d\'un utilisateur (MySQL / MariaDB)';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->addSql('ALTER TABLE page DROP FOREIGN KEY FK_140AB620A76ED395');
        $this->addSql('ALTER TABLE page CHANGE user_id user_id INT DEFAULT NULL');
        $this->addSql(
            'ALTER TABLE page ADD CONSTRAINT FK_140AB620A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE SET NULL',
        );
        $this->addSql('ALTER TABLE faq DROP FOREIGN KEY FK_E8FF75CCA76ED395');
        $this->addSql('ALTER TABLE faq CHANGE user_id user_id INT DEFAULT NULL');
        $this->addSql(
            'ALTER TABLE faq ADD CONSTRAINT FK_E8FF75CCA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE SET NULL',
        );
        $this->addSql('ALTER TABLE menu DROP FOREIGN KEY FK_7D053A93A76ED395');
        $this->addSql(
            'ALTER TABLE menu ADD CONSTRAINT FK_7D053A93A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE SET NULL',
        );
        $this->addSql('ALTER TABLE sql_manager DROP FOREIGN KEY FK_44D502A5A76ED395');
        $this->addSql('ALTER TABLE sql_manager CHANGE user_id user_id INT DEFAULT NULL');
        $this->addSql(
            'ALTER TABLE sql_manager ADD CONSTRAINT FK_44D502A5A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE SET NULL',
        );
        $this->addSql('ALTER TABLE page_revision DROP FOREIGN KEY FK_EDFC12ECA76ED395');
        $this->addSql('ALTER TABLE page_revision CHANGE user_id user_id INT DEFAULT NULL');
        $this->addSql(
            'ALTER TABLE page_revision ADD CONSTRAINT FK_EDFC12ECA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE SET NULL',
        );
        $this->addSql('ALTER TABLE comment DROP FOREIGN KEY FK_9474526C89731557');
        $this->addSql(
            'ALTER TABLE comment ADD CONSTRAINT FK_9474526C89731557 FOREIGN KEY (user_moderation_id) REFERENCES `user` (id) ON DELETE SET NULL',
        );
    }

    /**
     * Les lignes sans auteur sont rattachées au premier fondateur avant de rendre l'auteur obligatoire
     */
    public function down(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $orphans = (int) $this->connection->fetchOne(
            'SELECT (SELECT COUNT(*) FROM page WHERE user_id IS NULL) + (SELECT COUNT(*) FROM faq WHERE user_id IS NULL)' .
                ' + (SELECT COUNT(*) FROM sql_manager WHERE user_id IS NULL)' .
                ' + (SELECT COUNT(*) FROM page_revision WHERE user_id IS NULL)',
        );
        $founders = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM `user` WHERE founder = 1');
        $this->abortIf($orphans > 0 && $founders === 0, 'Aucun fondateur pour reprendre les contenus sans auteur');

        $this->addSql('ALTER TABLE page DROP FOREIGN KEY FK_140AB620A76ED395');
        $this->addSql('UPDATE page SET user_id = (SELECT MIN(id) FROM `user` WHERE founder = 1) WHERE user_id IS NULL');
        $this->addSql('ALTER TABLE page CHANGE user_id user_id INT NOT NULL');
        $this->addSql(
            'ALTER TABLE page ADD CONSTRAINT FK_140AB620A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)',
        );
        $this->addSql('ALTER TABLE faq DROP FOREIGN KEY FK_E8FF75CCA76ED395');
        $this->addSql('UPDATE faq SET user_id = (SELECT MIN(id) FROM `user` WHERE founder = 1) WHERE user_id IS NULL');
        $this->addSql('ALTER TABLE faq CHANGE user_id user_id INT NOT NULL');
        $this->addSql(
            'ALTER TABLE faq ADD CONSTRAINT FK_E8FF75CCA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)',
        );
        $this->addSql('ALTER TABLE menu DROP FOREIGN KEY FK_7D053A93A76ED395');
        $this->addSql(
            'ALTER TABLE menu ADD CONSTRAINT FK_7D053A93A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)',
        );
        $this->addSql('ALTER TABLE sql_manager DROP FOREIGN KEY FK_44D502A5A76ED395');
        $this->addSql(
            'UPDATE sql_manager SET user_id = (SELECT MIN(id) FROM `user` WHERE founder = 1) WHERE user_id IS NULL',
        );
        $this->addSql('ALTER TABLE sql_manager CHANGE user_id user_id INT NOT NULL');
        $this->addSql(
            'ALTER TABLE sql_manager ADD CONSTRAINT FK_44D502A5A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)',
        );
        $this->addSql('ALTER TABLE page_revision DROP FOREIGN KEY FK_EDFC12ECA76ED395');
        $this->addSql(
            'UPDATE page_revision SET user_id = (SELECT MIN(id) FROM `user` WHERE founder = 1) WHERE user_id IS NULL',
        );
        $this->addSql('ALTER TABLE page_revision CHANGE user_id user_id INT NOT NULL');
        $this->addSql(
            'ALTER TABLE page_revision ADD CONSTRAINT FK_EDFC12ECA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE',
        );
        $this->addSql('ALTER TABLE comment DROP FOREIGN KEY FK_9474526C89731557');
        $this->addSql(
            'ALTER TABLE comment ADD CONSTRAINT FK_9474526C89731557 FOREIGN KEY (user_moderation_id) REFERENCES `user` (id)',
        );
    }
}
