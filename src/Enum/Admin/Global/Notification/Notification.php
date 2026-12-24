<?php

declare(strict_types=1);
/**
 *
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Enum\Admin\Global\Notification;

use App\Enum\Admin\Module\CoreModuleId;

enum Notification: string
{
    /**
     * Notification bienvenue
     * @const
     */
    case WELCOME = 'NOTIFICATION_WELCOME';

    /**
     * Notification désactivation par l'utilisateur lui-même
     * @const
     */
    case SELF_DISABLED = 'NOTIFICATION_SELF_DISABLED';

    /**
     * Notification suppression par l'utilisateur lui-même
     * @const
     */
    case SELF_DELETE = 'NOTIFICATION_SELF_DELETE';

    /**
     * Notification anonymisation par l'utilisateur lui-même
     * @const
     */
    case SELF_ANONYMOUS = 'NOTIFICATION_SELF_ANONYMOUS';

    /**
     * Notification lors de la création d'un nouveau dump SQL
     * @const
     */
    case DUMP_SQL = 'NOTIFICATION_DUMP_SQL';

    /**
     * Notification lors de l'échec de la création d'un dump SQL
     * @const
     */
    case DUMP_SQL_ERROR = 'NOTIFICATION_DUMP_SQL_ERROR';

    /**
     * Notification lors de la création d'un nouveau fondateur
     */
    case NEW_FONDATEUR = 'NOTIFICATION_NEW_FONDATEUR';

    /**
     * Nouveau commentaire
     */
    case NEW_COMMENT = 'new_comment';

    /**
     * Page soumise à validation
     */
    case PAGE_VALIDATION_SUBMITTED = 'page_validation_submitted';

    /**
     * Page validée et publiée
     */
    case PAGE_VALIDATION_APPROVED = 'page_validation_approved';

    /**
     * Page refusée
     */
    case PAGE_VALIDATION_REFUSED = 'page_validation_refused';

    private const CONFIG = [
        self::WELCOME->value => [
            NotificationKeyConfig::CATEGORY->value => NotificationCategory::ADMIN->value,
            NotificationKeyConfig::LEVEL->value => NotificationLevel::INFO->value,
            NotificationKeyConfig::PARAMETERS->value => [
                'login' => '',
                'role' => '',
                'url_aide' => '',
            ],
            NotificationKeyConfig::TITLE->value => 'notification.msg.welcome.title',
            NotificationKeyConfig::CONTENT->value => 'notification.msg.welcome.content',
        ],
        self::SELF_DISABLED->value => [
            NotificationKeyConfig::CATEGORY->value => NotificationCategory::ADMIN->value,
            NotificationKeyConfig::LEVEL->value => NotificationLevel::WARNING->value,
            NotificationKeyConfig::PARAMETERS->value => [
                'login' => '',
            ],
            NotificationKeyConfig::TITLE->value => 'notification.msg.self_disabled.title',
            NotificationKeyConfig::CONTENT->value => 'notification.msg.self_disabled.content',
        ],
        self::SELF_DELETE->value => [
            NotificationKeyConfig::CATEGORY->value => NotificationCategory::ADMIN->value,
            NotificationKeyConfig::LEVEL->value => NotificationLevel::WARNING->value,
            NotificationKeyConfig::PARAMETERS->value => [
                'login' => '',
            ],
            NotificationKeyConfig::TITLE->value => 'notification.msg.self_delete.title',
            NotificationKeyConfig::CONTENT->value => 'notification.msg.self_delete.content',
        ],
        self::SELF_ANONYMOUS->value => [
            NotificationKeyConfig::CATEGORY->value => NotificationCategory::ADMIN->value,
            NotificationKeyConfig::LEVEL->value => NotificationLevel::WARNING->value,
            NotificationKeyConfig::PARAMETERS->value => [
                'login' => '',
            ],
            NotificationKeyConfig::TITLE->value => 'notification.msg.self_anonymous.title',
            NotificationKeyConfig::CONTENT->value => 'notification.msg.self_anonymous.content',
        ],
        self::DUMP_SQL->value => [
            NotificationKeyConfig::CATEGORY->value => NotificationCategory::SQL->value,
            NotificationKeyConfig::LEVEL->value => NotificationLevel::INFO->value,
            NotificationKeyConfig::PARAMETERS->value => [
                'file' => '',
                'url' => '',
            ],
            NotificationKeyConfig::TITLE->value => 'notification.msg.dump_sql.title',
            NotificationKeyConfig::CONTENT->value => 'notification.msg.dump_sql.content',
            NotificationKeyConfig::LINK->value => ['parameter' => 'url'],
        ],
        self::DUMP_SQL_ERROR->value => [
            NotificationKeyConfig::CATEGORY->value => NotificationCategory::SQL->value,
            NotificationKeyConfig::LEVEL->value => NotificationLevel::ALERT->value,
            NotificationKeyConfig::PARAMETERS->value => [
                'file' => '',
            ],
            NotificationKeyConfig::TITLE->value => 'notification.msg.dump_sql_error.title',
            NotificationKeyConfig::CONTENT->value => 'notification.msg.dump_sql_error.content',
        ],
        self::NEW_FONDATEUR->value => [
            NotificationKeyConfig::CATEGORY->value => NotificationCategory::ADMIN->value,
            NotificationKeyConfig::LEVEL->value => NotificationLevel::INFO->value,
            NotificationKeyConfig::PARAMETERS->value => [
                'login' => '',
                'url_aide' => '',
            ],
            NotificationKeyConfig::TITLE->value => 'notification.msg.new_fondateur.title',
            NotificationKeyConfig::CONTENT->value => 'notification.msg.new_fondateur.content',
        ],
        self::NEW_COMMENT->value => [
            NotificationKeyConfig::CATEGORY->value => NotificationCategory::COMMENT->value,
            NotificationKeyConfig::LEVEL->value => NotificationLevel::INFO->value,
            NotificationKeyConfig::PARAMETERS->value => [
                'author' => '',
                'status' => '',
                'page' => '',
                'id' => '',
            ],
            NotificationKeyConfig::TITLE->value => 'notification.msg.new_comment.title',
            NotificationKeyConfig::CONTENT->value => 'notification.msg.new_comment.content',
            NotificationKeyConfig::LINK->value => ['parameter' => 'id', 'module' => CoreModuleId::COMMENT->value],
        ],
        self::PAGE_VALIDATION_SUBMITTED->value => [
            NotificationKeyConfig::CATEGORY->value => NotificationCategory::PAGE->value,
            NotificationKeyConfig::LEVEL->value => NotificationLevel::INFO->value,
            NotificationKeyConfig::PARAMETERS->value => [
                'login' => '',
                'page' => '',
                'page_id' => '',
            ],
            NotificationKeyConfig::TITLE->value => 'notification.msg.page_validation_submitted.title',
            NotificationKeyConfig::CONTENT->value => 'notification.msg.page_validation_submitted.content',
            NotificationKeyConfig::LINK->value => ['parameter' => 'page_id', 'module' => CoreModuleId::PAGE->value],
        ],
        self::PAGE_VALIDATION_APPROVED->value => [
            NotificationKeyConfig::CATEGORY->value => NotificationCategory::PAGE->value,
            NotificationKeyConfig::LEVEL->value => NotificationLevel::INFO->value,
            NotificationKeyConfig::PARAMETERS->value => [
                'login' => '',
                'page' => '',
                'page_id' => '',
            ],
            NotificationKeyConfig::TITLE->value => 'notification.msg.page_validation_approved.title',
            NotificationKeyConfig::CONTENT->value => 'notification.msg.page_validation_approved.content',
            NotificationKeyConfig::LINK->value => ['parameter' => 'page_id', 'module' => CoreModuleId::PAGE->value],
        ],
        self::PAGE_VALIDATION_REFUSED->value => [
            NotificationKeyConfig::CATEGORY->value => NotificationCategory::PAGE->value,
            NotificationKeyConfig::LEVEL->value => NotificationLevel::WARNING->value,
            NotificationKeyConfig::PARAMETERS->value => [
                'login' => '',
                'page' => '',
                'page_id' => '',
                'reason' => '',
            ],
            NotificationKeyConfig::TITLE->value => 'notification.msg.page_validation_refused.title',
            NotificationKeyConfig::CONTENT->value => 'notification.msg.page_validation_refused.content',
            NotificationKeyConfig::LINK->value => ['parameter' => 'page_id', 'module' => CoreModuleId::PAGE->value],
        ],
    ];

    /**
     * Retourne une notification
     * @param string $key
     * @return array
     */
    public static function getNotification(string $key): array
    {
        return self::CONFIG[$key];
    }

    /**
     * Notification dont le titre porte cette clé de traduction, les clés étant enregistrées en base
     * @param string|null $title
     * @return self|null
     */
    public static function tryFromTitle(?string $title): ?self
    {
        foreach (self::cases() as $case) {
            if (self::CONFIG[$case->value][NotificationKeyConfig::TITLE->value] === $title) {
                return $case;
            }
        }
        return null;
    }

    /**
     * Lien de la notification : paramètre qui le porte et module cible (sans module, le paramètre est une adresse)
     * @return array{parameter: string, module?: string}|null
     */
    public function getLink(): ?array
    {
        return self::CONFIG[$this->value][NotificationKeyConfig::LINK->value] ?? null;
    }

    /**
     * Test si une notification existe
     * @param string $key
     * @return bool
     */
    public static function isExist(string $key): bool
    {
        return isset(self::CONFIG[$key]);
    }
}
