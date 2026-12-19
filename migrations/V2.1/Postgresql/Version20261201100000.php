<?php

declare(strict_types=1);
/**
 * Migration v2.1 (PostgreSQL) : ordre unique des éléments de menu
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace DoctrineMigrations\V2_1\Postgresql;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Équivalent PostgreSQL de DoctrineMigrations\V2_1\Mysql\Version20261201100000
 */
final class Version20261201100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Menus : render_order des éléments à la place de column_position / row_position, render_order du menu supprimé (PostgreSQL)';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof PostgreSQLPlatform), 'Migration réservée à PostgreSQL');

        $this->addSql('ALTER TABLE menu_element ADD render_order INT DEFAULT 1 NOT NULL');
        $this->addSql(
            'UPDATE menu_element SET render_order = o.rang FROM (SELECT id, ROW_NUMBER() OVER (PARTITION BY menu_id, parent_id ORDER BY column_position, row_position, id) AS rang FROM menu_element) o WHERE o.id = menu_element.id',
        );
        $this->addSql('ALTER TABLE menu_element ALTER render_order DROP DEFAULT');
        $this->addSql('ALTER TABLE menu_element DROP column_position');
        $this->addSql('ALTER TABLE menu_element DROP row_position');
        $this->addSql('ALTER TABLE menu DROP render_order');
    }

    public function down(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof PostgreSQLPlatform), 'Migration réservée à PostgreSQL');

        $this->addSql('ALTER TABLE menu ADD render_order INT DEFAULT 1 NOT NULL');
        $this->addSql('ALTER TABLE menu ALTER render_order DROP DEFAULT');
        $this->addSql(
            'ALTER TABLE menu_element ADD column_position INT DEFAULT 1 NOT NULL, ADD row_position INT DEFAULT 1 NOT NULL',
        );
        $this->addSql('UPDATE menu_element SET row_position = render_order');
        $this->addSql('ALTER TABLE menu_element ALTER column_position DROP DEFAULT');
        $this->addSql('ALTER TABLE menu_element ALTER row_position DROP DEFAULT');
        $this->addSql('ALTER TABLE menu_element DROP render_order');
    }
}
