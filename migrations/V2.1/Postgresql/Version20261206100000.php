<?php

declare(strict_types=1);
/**
 * Migration v2.1 (PostgreSQL) : contenus, révisions, requêtes SQL et modération gardés sans auteur à la suppression d'un utilisateur
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace DoctrineMigrations\V2_1\Postgresql;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Équivalent PostgreSQL de DoctrineMigrations\V2_1\Mysql\Version20261206100000
 */
final class Version20261206100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Utilisateurs : auteur mis à NULL à la suppression d\'un utilisateur (PostgreSQL)';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof PostgreSQLPlatform), 'Migration réservée à PostgreSQL');

        $this->addSql('ALTER TABLE page DROP CONSTRAINT FK_140AB620A76ED395');
        $this->addSql('ALTER TABLE page ALTER user_id DROP NOT NULL');
        $this->addSql(
            'ALTER TABLE page ADD CONSTRAINT FK_140AB620A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE SET NULL NOT DEFERRABLE',
        );
        $this->addSql('ALTER TABLE faq DROP CONSTRAINT FK_E8FF75CCA76ED395');
        $this->addSql('ALTER TABLE faq ALTER user_id DROP NOT NULL');
        $this->addSql(
            'ALTER TABLE faq ADD CONSTRAINT FK_E8FF75CCA76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE SET NULL NOT DEFERRABLE',
        );
        $this->addSql('ALTER TABLE menu DROP CONSTRAINT FK_7D053A93A76ED395');
        $this->addSql(
            'ALTER TABLE menu ADD CONSTRAINT FK_7D053A93A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE SET NULL NOT DEFERRABLE',
        );
        $this->addSql('ALTER TABLE sql_manager DROP CONSTRAINT FK_44D502A5A76ED395');
        $this->addSql('ALTER TABLE sql_manager ALTER user_id DROP NOT NULL');
        $this->addSql(
            'ALTER TABLE sql_manager ADD CONSTRAINT FK_44D502A5A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE SET NULL NOT DEFERRABLE',
        );
        $this->addSql('ALTER TABLE page_revision DROP CONSTRAINT FK_EDFC12ECA76ED395');
        $this->addSql('ALTER TABLE page_revision ALTER user_id DROP NOT NULL');
        $this->addSql(
            'ALTER TABLE page_revision ADD CONSTRAINT FK_EDFC12ECA76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE SET NULL NOT DEFERRABLE',
        );
        $this->addSql('ALTER TABLE comment DROP CONSTRAINT FK_9474526C89731557');
        $this->addSql(
            'ALTER TABLE comment ADD CONSTRAINT FK_9474526C89731557 FOREIGN KEY (user_moderation_id) REFERENCES "user" (id) ON DELETE SET NULL NOT DEFERRABLE',
        );
    }

    /**
     * Les lignes sans auteur sont rattachées au premier fondateur avant de rendre l'auteur obligatoire
     */
    public function down(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof PostgreSQLPlatform), 'Migration réservée à PostgreSQL');

        $orphans = (int) $this->connection->fetchOne(
            'SELECT (SELECT COUNT(*) FROM page WHERE user_id IS NULL) + (SELECT COUNT(*) FROM faq WHERE user_id IS NULL)' .
                ' + (SELECT COUNT(*) FROM sql_manager WHERE user_id IS NULL)' .
                ' + (SELECT COUNT(*) FROM page_revision WHERE user_id IS NULL)',
        );
        $founders = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM "user" WHERE founder = true');
        $this->abortIf($orphans > 0 && $founders === 0, 'Aucun fondateur pour reprendre les contenus sans auteur');

        $this->addSql('ALTER TABLE page DROP CONSTRAINT FK_140AB620A76ED395');
        $this->addSql(
            'UPDATE page SET user_id = (SELECT MIN(id) FROM "user" WHERE founder = true) WHERE user_id IS NULL',
        );
        $this->addSql('ALTER TABLE page ALTER user_id SET NOT NULL');
        $this->addSql(
            'ALTER TABLE page ADD CONSTRAINT FK_140AB620A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) NOT DEFERRABLE',
        );
        $this->addSql('ALTER TABLE faq DROP CONSTRAINT FK_E8FF75CCA76ED395');
        $this->addSql(
            'UPDATE faq SET user_id = (SELECT MIN(id) FROM "user" WHERE founder = true) WHERE user_id IS NULL',
        );
        $this->addSql('ALTER TABLE faq ALTER user_id SET NOT NULL');
        $this->addSql(
            'ALTER TABLE faq ADD CONSTRAINT FK_E8FF75CCA76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) NOT DEFERRABLE',
        );
        $this->addSql('ALTER TABLE menu DROP CONSTRAINT FK_7D053A93A76ED395');
        $this->addSql(
            'ALTER TABLE menu ADD CONSTRAINT FK_7D053A93A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) NOT DEFERRABLE',
        );
        $this->addSql('ALTER TABLE sql_manager DROP CONSTRAINT FK_44D502A5A76ED395');
        $this->addSql(
            'UPDATE sql_manager SET user_id = (SELECT MIN(id) FROM "user" WHERE founder = true) WHERE user_id IS NULL',
        );
        $this->addSql('ALTER TABLE sql_manager ALTER user_id SET NOT NULL');
        $this->addSql(
            'ALTER TABLE sql_manager ADD CONSTRAINT FK_44D502A5A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) NOT DEFERRABLE',
        );
        $this->addSql('ALTER TABLE page_revision DROP CONSTRAINT FK_EDFC12ECA76ED395');
        $this->addSql(
            'UPDATE page_revision SET user_id = (SELECT MIN(id) FROM "user" WHERE founder = true) WHERE user_id IS NULL',
        );
        $this->addSql('ALTER TABLE page_revision ALTER user_id SET NOT NULL');
        $this->addSql(
            'ALTER TABLE page_revision ADD CONSTRAINT FK_EDFC12ECA76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE',
        );
        $this->addSql('ALTER TABLE comment DROP CONSTRAINT FK_9474526C89731557');
        $this->addSql(
            'ALTER TABLE comment ADD CONSTRAINT FK_9474526C89731557 FOREIGN KEY (user_moderation_id) REFERENCES "user" (id) NOT DEFERRABLE',
        );
    }
}
