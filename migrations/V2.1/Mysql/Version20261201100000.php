<?php

declare(strict_types=1);
/**
 * Migration v2.1 (MySQL / MariaDB) : ordre unique des éléments de menu
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace DoctrineMigrations\V2_1\Mysql;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Équivalent MySQL / MariaDB de DoctrineMigrations\V2_1\Postgresql\Version20261201100000
 */
final class Version20261201100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Menus : render_order des éléments à la place de column_position / row_position, render_order du menu supprimé (MySQL / MariaDB)';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->addSql('ALTER TABLE menu_element ADD render_order INT NOT NULL DEFAULT 1');
        $this->addSql(
            'UPDATE menu_element me INNER JOIN (SELECT id, ROW_NUMBER() OVER (PARTITION BY menu_id, parent_id ORDER BY column_position, row_position, id) AS rang FROM menu_element) o ON o.id = me.id SET me.render_order = o.rang',
        );
        $this->addSql(
            'ALTER TABLE menu_element ALTER render_order DROP DEFAULT, DROP column_position, DROP row_position',
        );
        $this->addSql('ALTER TABLE menu DROP render_order');
    }

    public function down(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->addSql('ALTER TABLE menu ADD render_order INT NOT NULL DEFAULT 1');
        $this->addSql('ALTER TABLE menu ALTER render_order DROP DEFAULT');
        $this->addSql(
            'ALTER TABLE menu_element ADD column_position INT NOT NULL DEFAULT 1, ADD row_position INT NOT NULL DEFAULT 1',
        );
        $this->addSql('UPDATE menu_element SET row_position = render_order');
        $this->addSql(
            'ALTER TABLE menu_element ALTER column_position DROP DEFAULT, ALTER row_position DROP DEFAULT, DROP render_order',
        );
    }
}
