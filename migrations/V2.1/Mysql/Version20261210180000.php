<?php

declare(strict_types=1);
/**
 * Migration v2.1 (MySQL / MariaDB) : option utilisateur OU_THEME_SITE retirée
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace DoctrineMigrations\V2_1\Mysql;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Équivalent MySQL / MariaDB de DoctrineMigrations\V2_1\Postgresql\Version20261210180000
 */
final class Version20261210180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Options utilisateur : OU_THEME_SITE supprimée (MySQL / MariaDB)';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->addSql("DELETE FROM option_user WHERE `key` = 'OU_THEME_SITE'");
    }

    public function down(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        // Valeur du site reprise pour chaque compte, comme à leur création
        $this->addSql(
            "INSERT INTO option_user (user_id, `key`, value, created_at, update_at) SELECT u.id, 'OU_THEME_SITE', " .
                "(SELECT o.value FROM option_system o WHERE o.`key` = 'OS_THEME_SITE'), CURRENT_TIMESTAMP, CURRENT_TIMESTAMP " .
                'FROM `user` u',
        );
    }
}
