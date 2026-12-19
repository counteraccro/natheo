<?php

declare(strict_types=1);
/**
 * Migration v2.1 (PostgreSQL) : date de modification d'une requête du gestionnaire SQL
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace DoctrineMigrations\V2_1\Postgresql;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Équivalent MySQL / MariaDB : DoctrineMigrations\V2_1\Mysql\Version20261215100000
 */
final class Version20261215100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Gestionnaire SQL : colonne update_at renommée updated_at (PostgreSQL)';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof PostgreSQLPlatform), 'Migration réservée à PostgreSQL');

        $this->addSql('ALTER TABLE sql_manager RENAME COLUMN update_at TO updated_at');
    }

    public function down(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof PostgreSQLPlatform), 'Migration réservée à PostgreSQL');

        $this->addSql('ALTER TABLE sql_manager RENAME COLUMN updated_at TO update_at');
    }
}
