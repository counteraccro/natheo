<?php

declare(strict_types=1);
/**
 * Migration v2.1 (MySQL / MariaDB) : sauvegardes automatiques des pages en base (page_revision)
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace DoctrineMigrations\V2_1\Mysql;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Équivalent MySQL / MariaDB de DoctrineMigrations\V2_1\Postgresql\Version20261205120000
 */
final class Version20261205120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Pages : table page_revision des sauvegardes automatiques (MySQL / MariaDB)';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->addSql(
            'CREATE TABLE page_revision (id INT AUTO_INCREMENT NOT NULL, data JSON NOT NULL, created_at DATETIME NOT NULL, page_id INT DEFAULT NULL, user_id INT NOT NULL, INDEX idx_page_revision_created_at (created_at), INDEX IDX_EDFC12ECC4663E4 (page_id), INDEX IDX_EDFC12ECA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4',
        );
        $this->addSql(
            'ALTER TABLE page_revision ADD CONSTRAINT FK_EDFC12ECC4663E4 FOREIGN KEY (page_id) REFERENCES page (id) ON DELETE CASCADE',
        );
        $this->addSql(
            'ALTER TABLE page_revision ADD CONSTRAINT FK_EDFC12ECA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE',
        );
    }

    public function down(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->addSql('ALTER TABLE page_revision DROP FOREIGN KEY FK_EDFC12ECC4663E4');
        $this->addSql('ALTER TABLE page_revision DROP FOREIGN KEY FK_EDFC12ECA76ED395');
        $this->addSql('DROP TABLE page_revision');
    }
}
