<?php

declare(strict_types=1);
/**
 * Migration v2.1 (MySQL / MariaDB) : élément de menu sans lien stocké sans lien externe, à la place de « # »
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace DoctrineMigrations\V2_1\Mysql;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Équivalent MySQL / MariaDB de DoctrineMigrations\V2_1\Postgresql\Version20261202160000
 */
final class Version20261202160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Menus : liens externes « # » et vides remplacés par null (MySQL / MariaDB)';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->addSql(
            "UPDATE menu_element_translation SET external_link = NULL WHERE TRIM(external_link) IN ('#', '')",
        );
    }

    public function down(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->addSql(
            "UPDATE menu_element_translation SET external_link = '#' WHERE external_link IS NULL " .
                'AND menu_element_id IN (SELECT id FROM menu_element WHERE page_id IS NULL)',
        );
    }
}
