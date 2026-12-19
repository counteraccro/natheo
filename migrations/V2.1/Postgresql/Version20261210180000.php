<?php

declare(strict_types=1);
/**
 * Migration v2.1 (PostgreSQL) : option utilisateur OU_THEME_SITE retirée
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace DoctrineMigrations\V2_1\Postgresql;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Équivalent PostgreSQL de DoctrineMigrations\V2_1\Mysql\Version20261210180000
 */
final class Version20261210180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Options utilisateur : OU_THEME_SITE supprimée (PostgreSQL)';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof PostgreSQLPlatform), 'Migration réservée à PostgreSQL');

        $this->addSql("DELETE FROM option_user WHERE \"key\" = 'OU_THEME_SITE'");
    }

    public function down(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof PostgreSQLPlatform), 'Migration réservée à PostgreSQL');

        // Valeur du site reprise pour chaque compte, comme à leur création
        $this->addSql(
            "INSERT INTO option_user (user_id, \"key\", value, created_at, update_at) SELECT u.id, 'OU_THEME_SITE', " .
                "(SELECT o.value FROM option_system o WHERE o.\"key\" = 'OS_THEME_SITE'), CURRENT_TIMESTAMP, CURRENT_TIMESTAMP " .
                "FROM \"user\" u",
        );
    }
}
