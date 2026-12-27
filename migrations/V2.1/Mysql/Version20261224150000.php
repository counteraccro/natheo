<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Migration v2.1 (MySQL / MariaDB) : carrousels
 */

namespace DoctrineMigrations\V2_1\Mysql;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Équivalent PostgreSQL : DoctrineMigrations\V2_1\Postgresql\Version20261224150000
 */
final class Version20261224150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Carrousels, leurs images, titres et légendes (MySQL / MariaDB)';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->addSql(
            'CREATE TABLE carousel_image (id INT AUTO_INCREMENT NOT NULL, render_order INT NOT NULL, carousel_id INT NOT NULL, media_id INT NOT NULL, UNIQUE INDEX UNIQ_CAROUSEL_IMAGE_MEDIA (carousel_id, media_id), INDEX IDX_AABDD99C1CE5B98 (carousel_id), INDEX IDX_AABDD99EA9FDD75 (media_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4',
        );
        $this->addSql(
            'CREATE TABLE carousel_translation (id INT AUTO_INCREMENT NOT NULL, locale VARCHAR(10) NOT NULL, title VARCHAR(255) NOT NULL, carousel_id INT NOT NULL, UNIQUE INDEX UNIQ_CAROUSEL_TRANSLATION_LOCALE (carousel_id, locale), INDEX IDX_F5E5CAEBC1CE5B98 (carousel_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4',
        );
        $this->addSql(
            'CREATE TABLE carousel_image_translation (id INT AUTO_INCREMENT NOT NULL, locale VARCHAR(10) NOT NULL, caption VARCHAR(255) NOT NULL, carousel_image_id INT NOT NULL, UNIQUE INDEX UNIQ_CAROUSEL_IMAGE_TRANSLATION_LOCALE (carousel_image_id, locale), INDEX IDX_1BFF9118E1118777 (carousel_image_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4',
        );
        $this->addSql(
            'CREATE TABLE carousel (id INT AUTO_INCREMENT NOT NULL, format VARCHAR(20) NOT NULL, disabled TINYINT NOT NULL, created_at DATETIME NOT NULL, update_at DATETIME NOT NULL, user_id INT DEFAULT NULL, INDEX IDX_1DD74700A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4',
        );
        $this->addSql(
            'ALTER TABLE carousel_image ADD CONSTRAINT FK_AABDD99C1CE5B98 FOREIGN KEY (carousel_id) REFERENCES carousel (id) ON DELETE CASCADE',
        );
        $this->addSql(
            'ALTER TABLE carousel_image ADD CONSTRAINT FK_AABDD99EA9FDD75 FOREIGN KEY (media_id) REFERENCES media (id)',
        );
        $this->addSql(
            'ALTER TABLE carousel_translation ADD CONSTRAINT FK_F5E5CAEBC1CE5B98 FOREIGN KEY (carousel_id) REFERENCES carousel (id) ON DELETE CASCADE',
        );
        $this->addSql(
            'ALTER TABLE carousel_image_translation ADD CONSTRAINT FK_1BFF9118E1118777 FOREIGN KEY (carousel_image_id) REFERENCES carousel_image (id) ON DELETE CASCADE',
        );
        $this->addSql(
            'ALTER TABLE carousel ADD CONSTRAINT FK_1DD74700A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE SET NULL',
        );
    }

    public function down(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->addSql('DROP TABLE carousel_image_translation');
        $this->addSql('DROP TABLE carousel_image');
        $this->addSql('DROP TABLE carousel_translation');
        $this->addSql('DROP TABLE carousel');
    }
}
