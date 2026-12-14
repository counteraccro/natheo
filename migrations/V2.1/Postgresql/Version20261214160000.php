<?php

declare(strict_types=1);
/**
 * Migration v2.1 (PostgreSQL) : champs modifiés d'une action du journal
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace DoctrineMigrations\V2_1\Postgresql;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Équivalent MySQL / MariaDB : DoctrineMigrations\V2_1\Mysql\Version20261214160000
 */
final class Version20261214160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Journal des actions : colonne changes (PostgreSQL)';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof PostgreSQLPlatform), 'Migration réservée à PostgreSQL');

        $this->addSql('ALTER TABLE action_log ADD changes JSON DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof PostgreSQLPlatform), 'Migration réservée à PostgreSQL');

        $this->addSql('ALTER TABLE action_log DROP changes');
    }
}
