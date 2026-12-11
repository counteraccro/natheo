<?php

declare(strict_types=1);
/**
 * Migration v2.1 (MySQL / MariaDB) : nombre de commentaires d'une page compté à la lecture, colonne page.nb_comment supprimée
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace DoctrineMigrations\V2_1\Mysql;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Équivalent MySQL / MariaDB de DoctrineMigrations\V2_1\Postgresql\Version20261205100000
 */
final class Version20261205100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Pages : suppression de la colonne nb_comment (MySQL / MariaDB)';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->addSql('ALTER TABLE page DROP nb_comment');
    }

    public function down(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->addSql('ALTER TABLE page ADD nb_comment INT DEFAULT 0 NOT NULL');
        $this->addSql(
            'UPDATE page SET nb_comment = (SELECT COUNT(comment.id) FROM comment ' .
                'WHERE comment.page_id = page.id AND comment.status = 2)',
        );
    }
}
