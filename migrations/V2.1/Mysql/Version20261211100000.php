<?php

declare(strict_types=1);
/**
 * Migration v2.1 (MySQL / MariaDB) : clés des options renommées, doublons supprimés, contraintes d'unicité
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace DoctrineMigrations\V2_1\Mysql;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Équivalent PostgreSQL : DoctrineMigrations\V2_1\Postgresql\Version20261211100000
 */
final class Version20261211100000 extends AbstractMigration
{
    /**
     * Anciennes clés des options système et leur nouveau nom
     * @var array<string, string>
     */
    private const array SYSTEM_KEYS = [
        'OS_SITE_NAME' => 'site_name',
        'OS_OPEN_SITE' => 'site_open',
        'OS_ADRESSE_SITE' => 'site_address',
        'OS_THEME_FRONT_SITE' => 'site_theme',
        'OS_DEFAULT_LANGUAGE' => 'default_language',
        'OS_FRONT_FOOTER_SOCIAL_GITHUB_URL' => 'social_github_url',
        'OS_FRONT_FOOTER_SOCIAL_LINKEDIN_URL' => 'social_linkedin_url',
        'OS_FRONT_FOOTER_SOCIAL_YOUTUBE_URL' => 'social_youtube_url',
        'OS_FRONT_FOOTER_SOCIAL_X_URL' => 'social_x_url',
        'OS_FRONT_FOOTER_SOCIAL_FACEBOOK_URL' => 'social_facebook_url',
        'OS_FRONT_FOOTER_SOCIAL_INSTAGRAM_URL' => 'social_instagram_url',
        'OS_FRONT_FOOTER_SOCIAL_TIKTOK_URL' => 'social_tiktok_url',
        'OS_FRONT_SCRIPT_TOP' => 'script_head',
        'OS_FRONT_SCRIPT_START_BODY' => 'script_body_start',
        'OS_FRONT_SCRIPT_END_BODY' => 'script_body_end',
        'OS_FRONT_CONSENT_ENABLED' => 'consent_enabled',
        'OS_FRONT_CONSENT_RESET_AT' => 'consent_reset_at',
        'OS_FRONT_CONSENT_TEXT' => 'consent_text',
        'OS_FRONT_CONSENT_ACCEPT_LABEL' => 'consent_accept_label',
        'OS_FRONT_CONSENT_REFUSE_LABEL' => 'consent_refuse_label',
        'OS_FRONT_FOOTER_TEXTE' => 'footer_text',
        'OS_FRONT_ROBOT_NO_INDEX' => 'robots_noindex',
        'OS_FRONT_ROBOT_NO_FOLLOW' => 'robots_nofollow',
        'OS_ALLOW_DELETE_DATA' => 'data_deletion',
        'OS_REPLACE_DELETE_USER' => 'user_deletion_anonymize',
        'OS_CONFIRM_LEAVE_FORM' => 'confirm_leave_form',
        'OS_PAGE_VALIDATION' => 'page_validation',
        'OS_NB_ELEMENT' => 'items_per_page',
        'OS_LOG_DOCTRINE' => 'log_database_changes',
        'OS_MAIL_NOTIFICATION' => 'mail_enabled',
        'OS_MAIL_RESET_PASSWORD_TIME' => 'password_reset_lifetime',
        'OS_MAIL_FROM' => 'mail_from',
        'OS_MAIL_REPLY_TO' => 'mail_reply_to',
        'OS_MAIL_SIGNATURE' => 'mail_signature',
        'OS_NOTIFICATION' => 'notifications_enabled',
        'OS_PURGE_NOTIFICATION' => 'notification_purge_days',
        'OS_MEDIA_PATH' => 'media_path',
        'OS_MEDIA_URL' => 'media_url',
        'OS_MEDIA_VIDEO_MAX_SIZE' => 'media_video_max_size',
        'OS_OPEN_API' => 'api_open',
        'OS_API_TIME_VALIDATE_USER_TOKEN' => 'user_session_lifetime',
        'OS_FRONT_API_TOKEN' => 'front_api_token',
        'OS_OPEN_COMMENT' => 'comments_open',
        'OS_NEW_COMMENT_WAIT_VALIDATION' => 'comment_moderation',
    ];

    /**
     * Anciennes clés des options utilisateur et leur nouveau nom
     * @var array<string, string>
     */
    private const array USER_KEYS = [
        'OU_DEFAULT_LANGUAGE' => 'language',
        'OU_NB_ELEMENT' => 'items_per_page',
        'OU_ADMIN_THEME' => 'admin_theme',
        'OU_DEFAULT_PERSONAL_DATA_RENDER' => 'name_display',
    ];

    public function getDescription(): string
    {
        return 'Options : clés renommées, doublons supprimés, contraintes d\'unicité (MySQL / MariaDB)';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->renameKeys('option_system', self::SYSTEM_KEYS);
        $this->renameKeys('option_user', self::USER_KEYS);
        $this->addSql("UPDATE option_user SET value = 'anonymous' WHERE `key` = 'name_display' AND value = 'anonyme'");

        // Lignes des clés inconnues (OS_THEME_SITE, OS_MEDIA_CREATE_PHYSICAL_FOLDER…) et doublons, la plus récente gardée
        $this->addSql('DELETE FROM option_system WHERE `key` NOT IN (' . $this->quoteList(self::SYSTEM_KEYS) . ')');
        $this->addSql('DELETE FROM option_user WHERE `key` NOT IN (' . $this->quoteList(self::USER_KEYS) . ')');
        $this->addSql(
            'DELETE FROM option_system WHERE id NOT IN (SELECT id FROM (SELECT MAX(id) AS id FROM option_system ' .
                'GROUP BY `key`) kept)',
        );
        $this->addSql(
            'DELETE FROM option_user WHERE id NOT IN (SELECT id FROM (SELECT MAX(id) AS id FROM option_user ' .
                'GROUP BY user_id, `key`) kept)',
        );

        $this->addSql('ALTER TABLE option_user CHANGE `key` `key` VARCHAR(100) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_OPTION_SYSTEM_KEY ON option_system (`key`)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_OPTION_USER_USER_KEY ON option_user (user_id, `key`)');
    }

    public function down(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->addSql('DROP INDEX UNIQ_OPTION_USER_USER_KEY ON option_user');
        $this->addSql('DROP INDEX UNIQ_OPTION_SYSTEM_KEY ON option_system');
        $this->addSql('ALTER TABLE option_user CHANGE `key` `key` LONGTEXT NOT NULL');

        $this->addSql("UPDATE option_user SET value = 'anonyme' WHERE `key` = 'name_display' AND value = 'anonymous'");
        $this->renameKeys('option_system', array_flip(self::SYSTEM_KEYS));
        $this->renameKeys('option_user', array_flip(self::USER_KEYS));
    }

    /**
     * Renomme les clés d'une table d'options
     * @param string $table
     * @param array<string, string> $keys ancienne clé => nouvelle clé
     * @return void
     */
    private function renameKeys(string $table, array $keys): void
    {
        foreach ($keys as $old => $new) {
            $this->addSql(
                sprintf(
                    'UPDATE %s SET `key` = %s WHERE `key` = %s',
                    $table,
                    $this->connection->quote($new),
                    $this->connection->quote($old),
                ),
            );
        }
    }

    /**
     * Nouvelles clés citées, séparées par des virgules
     * @param array<string, string> $keys
     * @return string
     */
    private function quoteList(array $keys): string
    {
        return implode(', ', array_map(fn(string $key) => $this->connection->quote($key), $keys));
    }
}
