<?php

declare(strict_types=1);
/**
 * Migration v2.1 (MySQL / MariaDB) : date de modification d'une requête du gestionnaire SQL
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace DoctrineMigrations\V2_1\Mysql;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Équivalent PostgreSQL : DoctrineMigrations\V2_1\Postgresql\Version20261215100000
 */
final class Version20261215100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Gestionnaire SQL : colonne update_at renommée updated_at (MySQL / MariaDB)';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->addSql('ALTER TABLE sql_manager RENAME COLUMN update_at TO updated_at');
    }

    public function down(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->addSql('ALTER TABLE sql_manager RENAME COLUMN updated_at TO update_at');
    }
}
