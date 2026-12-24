<?php

declare(strict_types=1);
/**
 * Migration v2.1 (MySQL / MariaDB) : mise en page du sous-menu propre à un élément de menu
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace DoctrineMigrations\V2_1\Mysql;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Équivalent MySQL / MariaDB de DoctrineMigrations\V2_1\Postgresql\Version20261202100000
 */
final class Version20261202100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Menus : layout des éléments, mise en page de leur sous-menu (MySQL / MariaDB)';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->addSql('ALTER TABLE menu_element ADD layout INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->addSql('ALTER TABLE menu_element DROP layout');
    }
}
