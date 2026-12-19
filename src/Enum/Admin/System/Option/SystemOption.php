<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Clés des options système du cœur : clé en base et identifiant d'API
 */

namespace App\Enum\Admin\System\Option;

enum SystemOption: string
{
    case SITE_NAME = 'site_name';

    case SITE_ADDRESS = 'site_address';

    case SITE_OPEN = 'site_open';

    case SITE_THEME = 'site_theme';

    case DEFAULT_LANGUAGE = 'default_language';

    case FOOTER_TEXT = 'footer_text';

    case SOCIAL_GITHUB_URL = 'social_github_url';

    case SOCIAL_LINKEDIN_URL = 'social_linkedin_url';

    case SOCIAL_YOUTUBE_URL = 'social_youtube_url';

    case SOCIAL_X_URL = 'social_x_url';

    case SOCIAL_FACEBOOK_URL = 'social_facebook_url';

    case SOCIAL_INSTAGRAM_URL = 'social_instagram_url';

    case SOCIAL_TIKTOK_URL = 'social_tiktok_url';

    case SCRIPT_HEAD = 'script_head';

    case SCRIPT_BODY_START = 'script_body_start';

    case SCRIPT_BODY_END = 'script_body_end';

    case CONSENT_ENABLED = 'consent_enabled';

    case CONSENT_RESET_AT = 'consent_reset_at';

    case CONSENT_TEXT = 'consent_text';

    case CONSENT_ACCEPT_LABEL = 'consent_accept_label';

    case CONSENT_REFUSE_LABEL = 'consent_refuse_label';

    case ROBOTS_NOINDEX = 'robots_noindex';

    case ROBOTS_NOFOLLOW = 'robots_nofollow';

    case CONFIRM_LEAVE_FORM = 'confirm_leave_form';

    case PAGE_VALIDATION = 'page_validation';

    case ITEMS_PER_PAGE = 'items_per_page';

    case DATA_DELETION = 'data_deletion';

    case USER_DELETION_ANONYMIZE = 'user_deletion_anonymize';

    case MAIL_ENABLED = 'mail_enabled';

    case MAIL_FROM = 'mail_from';

    case MAIL_REPLY_TO = 'mail_reply_to';

    case MAIL_SIGNATURE = 'mail_signature';

    case PASSWORD_RESET_LIFETIME = 'password_reset_lifetime';

    case NOTIFICATIONS_ENABLED = 'notifications_enabled';

    case NOTIFICATION_PURGE_DAYS = 'notification_purge_days';

    case COMMENTS_OPEN = 'comments_open';

    case COMMENT_MODERATION = 'comment_moderation';

    case MEDIA_PATH = 'media_path';

    case MEDIA_URL = 'media_url';

    case MEDIA_VIDEO_MAX_SIZE = 'media_video_max_size';

    case API_OPEN = 'api_open';

    case USER_SESSION_LIFETIME = 'user_session_lifetime';

    case FRONT_API_TOKEN = 'front_api_token';

    case LOG_DATABASE_CHANGES = 'log_database_changes';

    case ACTION_LOG_PURGE_DAYS = 'action_log_purge_days';

    case BACKGROUND_TASK_PURGE_DAYS = 'background_task_purge_days';
}
