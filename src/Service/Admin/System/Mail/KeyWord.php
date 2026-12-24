<?php

declare(strict_types=1);
/**
 * Gestion des mots clés des emails
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Service\Admin\System\Mail;

use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Mail\MailKey;
use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Admin\Option\SystemOptions;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class KeyWord
{
    /**
     * Clé email de l'user
     * @var string
     */
    private const USER_EMAIL = 'user.email';

    /**
     * Clé login de l'user
     * @var string
     */
    private const USER_LOGIN = 'user.login';

    /**
     * Clé prénom de l'user
     * @var string
     */
    private const USER_FIRSTNAME = 'user.firstname';

    /**
     * Clé nom de l'user
     * @var string
     */
    private const USER_LASTNAME = 'user.lastname';

    /**
     * Clé du login de l'admin qui réalise l'action
     * @var string
     */
    private const ADMIN_LOGIN_ACTION = 'admin.login';

    /**
     * Clé nom du site
     * @var string
     */
    private const GLOBAL_SITE_NAME = 'global.site_name';

    /**
     * Clé url index site
     * @var string
     */
    private const GLOBAL_URL = 'global.url';

    /**
     * Clé temps validité lien
     * @var string
     */
    private const URL_TIME = 'url.time';

    /**
     * Clé url changement du mot de passe
     * @var string
     */
    private const GLOBAL_URL_CHANGE_PASSWORD = 'global.url_change_psw';

    /**
     * Clé pour les mots clés globaux
     * @var string
     */
    private const KEY_GLOBAL = 'global';

    /**
     * Clé pour les mots clés globaux
     * @var string
     */
    public const KEY_SEARCH = 'search';

    /**
     * Clé pour les mots clés globaux
     * @var string
     */
    public const KEY_REPLACE = 'replace';

    /**
     * Clé des valeurs sans échappement Markdown, pour l'objet de l'email
     * @var string
     */
    public const KEY_REPLACE_PLAIN = 'replacePlain';

    /**
     * Mots-clés dont la valeur n'est pas une saisie et reste sans échappement dans le texte
     * @var string[]
     */
    private const NOT_ESCAPED = [self::GLOBAL_URL, self::GLOBAL_URL_CHANGE_PASSWORD, self::URL_TIME];

    /**
     * Tableau contenant l'ensemble des keyWords de tous les emails
     * @var array|array[]
     */
    private array $tabKeyWord = [
        self::KEY_GLOBAL => [
            self::USER_EMAIL => '',
            self::USER_LOGIN => '',
            self::USER_FIRSTNAME => '',
            self::USER_LASTNAME => '',
            self::GLOBAL_URL => '',
            self::GLOBAL_SITE_NAME => '',
        ],
        MailKey::CHANGE_PASSWORD->value => [
            self::GLOBAL_URL_CHANGE_PASSWORD => '',
            self::URL_TIME => '',
        ],
        MailKey::RESET_PASSWORD->value => [
            self::GLOBAL_URL_CHANGE_PASSWORD => '',
            self::ADMIN_LOGIN_ACTION => '',
            self::URL_TIME => '',
        ],
        MailKey::ACCOUNT_ADM_DISABLE->value => [
            self::ADMIN_LOGIN_ACTION => '',
        ],
        MailKey::ACCOUNT_ADM_ENABLE->value => [
            self::ADMIN_LOGIN_ACTION => '',
        ],
        MailKey::CREATE_ACCOUNT_ADM->value => [
            self::GLOBAL_URL_CHANGE_PASSWORD => '',
            self::ADMIN_LOGIN_ACTION => '',
            self::URL_TIME => '',
        ],
        MailKey::SELF_DISABLED_ACCOUNT->value => [],
        MailKey::SELF_DELETE_ACCOUNT->value => [],
        MailKey::SELF_ANONYMOUS_ACCOUNT->value => [],
    ];

    /**
     * Tableau courant contenant les keyWord d'un email
     * @var array
     */
    private array $currentTabKeyWord;

    /**
     * @param string $key
     */
    public function __construct(string $key)
    {
        $this->currentTabKeyWord = $this->tabKeyWord[self::KEY_GLOBAL];
        if (isset($this->tabKeyWord[$key])) {
            $this->currentTabKeyWord = array_merge($this->currentTabKeyWord, $this->tabKeyWord[$key]);
        }
    }

    /**
     * Convertie en string les clés du tableau courant de keyWord
     * de la cle d'un email
     * @return string
     */
    public function getStringTabKeyWord(): string
    {
        return implode('|', array_keys($this->currentTabKeyWord));
    }

    /**
     * Mots-clés de l'email, sans crochets
     * @return string[]
     */
    public function getKeys(): array
    {
        return array_keys($this->currentTabKeyWord);
    }

    /**
     * Indique si l'email contient le lien de choix du mot de passe
     * @return bool
     */
    public function hasPasswordLink(): bool
    {
        return isset($this->currentTabKeyWord[self::GLOBAL_URL_CHANGE_PASSWORD]);
    }

    /**
     * Renvoi sous la forme d'un tableau les keyWords + leurs valeurs associés
     * @param User $user
     * @param SystemOptions $systemOptions
     * @return array
     */
    private function getGlobalKeyWord(User $user, SystemOptions $systemOptions): array
    {
        $url = $systemOptions->string(SystemOption::SITE_ADDRESS);
        $siteName = $systemOptions->string(SystemOption::SITE_NAME);

        return [
            '[[' . self::USER_LOGIN . ']]' => (string) $user->getLogin(),
            '[[' . self::USER_EMAIL . ']]' => (string) $user->getEmail(),
            '[[' . self::USER_FIRSTNAME . ']]' => (string) $user->getFirstname(),
            '[[' . self::USER_LASTNAME . ']]' => (string) $user->getLastname(),
            '[[' . self::GLOBAL_URL . ']]' => $url,
            '[[' . self::GLOBAL_SITE_NAME . ']]' => (string) $siteName,
        ];
    }

    /**
     * Échappe une valeur saisie pour qu'elle reste du texte dans le Markdown de l'email :
     * ponctuation ASCII précédée d'un antislash
     * @param string $value
     * @return string
     */
    private function escape(string $value): string
    {
        return preg_replace('/[!-\/:-@\[-`{-~]/', '\\\\$0', $value);
    }

    /**
     * Format le retour sous la forme d'un tableau avec les clés search, replace (valeurs échappées pour le texte)
     * et replacePlain (valeurs brutes pour l'objet) ; les retours à la ligne deviennent des espaces
     * @param array<string, string> $return
     * @return array
     */
    private function formatReturnValue(array $return): array
    {
        $plain = array_map(fn(string $value) => preg_replace('/\R+/u', ' ', $value), $return);
        $escaped = [];
        foreach ($plain as $search => $value) {
            $escaped[] = in_array(trim($search, '[]'), self::NOT_ESCAPED, true) ? $value : $this->escape($value);
        }

        return [
            self::KEY_SEARCH => array_keys($plain),
            self::KEY_REPLACE => $escaped,
            self::KEY_REPLACE_PLAIN => array_values($plain),
        ];
    }

    /**
     * Renvoi sous la forme d'un tableau le keyWord ADMIN_LOGIN_ACTION
     * @param User $user
     * @return array
     */
    private function getAdminLoginAction(User $user)
    {
        return [
            '[[' . self::ADMIN_LOGIN_ACTION . ']]' => (string) $user->getLogin(),
        ];
    }

    /**
     * Renvoi le tableau de keyWord avec les valeurs correspondantes pour l'email
     * change password
     * @param User $user
     * @param string $urlChangePassword
     * @param SystemOptions $systemOptions
     * @return array
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getMailChangePassword(User $user, string $urlChangePassword, SystemOptions $systemOptions): array
    {
        $url = $systemOptions->string(SystemOption::SITE_ADDRESS);

        $tab = $this->getGlobalKeyWord($user, $systemOptions);
        $tab2 = [
            '[[' . self::GLOBAL_URL_CHANGE_PASSWORD . ']]' => $url . $urlChangePassword,
            '[[' . self::URL_TIME . ']]' => $systemOptions->string(SystemOption::PASSWORD_RESET_LIFETIME),
        ];
        $tab = array_merge($tab, $tab2);

        return $this->formatReturnValue($tab);
    }

    /**
     * Renvoi le tableau de keyWord avec les valeurs correspondantes pour l'email
     * disabled account admin
     * @param User $user
     * @param User $admin
     * @param SystemOptions $systemOptions
     * @return array
     */
    public function getTabMailAccountAdmDisabled(User $user, User $admin, SystemOptions $systemOptions): array
    {
        $tab = $this->getGlobalKeyWord($user, $systemOptions);
        $tab2 = $this->getAdminLoginAction($admin);
        $tab = array_merge($tab, $tab2);
        return $this->formatReturnValue($tab);
    }

    /**
     * Renvoi le tableau de keyWord avec les valeurs correspondantes pour l'email
     * enable account admin
     * @param User $user
     * @param User $admin
     * @param SystemOptions $systemOptions
     * @return array
     */
    public function getTabMailAccountAdmEnabled(User $user, User $admin, SystemOptions $systemOptions): array
    {
        return $this->getTabMailAccountAdmDisabled($user, $admin, $systemOptions);
    }

    /**
     * Renvoi le tableau de keyWord avec les valeurs correspondantes pour l'email
     * create new account adm
     * @param User $user
     * @param User $admin
     * @param SystemOptions $systemOptions
     * @return array
     */
    public function getTabMailCreateAccountAdm(
        User $user,
        User $admin,
        string $url,
        SystemOptions $systemOptions,
    ): array {
        return $this->getTabMailResetPassword($user, $admin, $url, $systemOptions);
    }

    /**
     * Renvoi le tableau de keyWord avec les valeurs correspondantes pour l'email
     * self disabled
     * @param User $user
     * @param User $admin
     * @param SystemOptions $systemOptions
     * @return array
     */
    public function getTabMailSelfDisabled(User $user, SystemOptions $systemOptions): array
    {
        $tab = $this->getGlobalKeyWord($user, $systemOptions);
        return $this->formatReturnValue($tab);
    }

    /**
     * Renvoi le tableau de keyWord avec les valeurs correspondantes pour l'email
     * self delete
     * @param User $user
     * @param User $admin
     * @param SystemOptions $systemOptions
     * @return array
     */
    public function getTabMailSelfDelete(User $user, SystemOptions $systemOptions): array
    {
        return $this->getTabMailSelfDisabled($user, $systemOptions);
    }

    /**
     * Renvoi le tableau de keyWord avec les valeurs correspondantes pour l'email
     * self anonymous
     * @param User $user
     * @param SystemOptions $systemOptions
     * @return array
     */
    public function getTabMailSelfAnonymous(User $user, SystemOptions $systemOptions): array
    {
        return $this->getTabMailSelfDisabled($user, $systemOptions);
    }

    /**
     * Renvoi le tableau de keyWord avec les valeurs correspondantes pour l'email reset de mot de passe
     * @param User $user
     * @param User $admin
     * @param UrlGeneratorInterface $router
     * @param SystemOptions $systemOptions
     * @return array
     */
    public function getTabMailResetPassword(
        User $user,
        User $admin,
        string $urlPath,
        SystemOptions $systemOptions,
    ): array {
        $url = $systemOptions->string(SystemOption::SITE_ADDRESS);
        $minutes = $systemOptions->string(SystemOption::PASSWORD_RESET_LIFETIME);

        $tab = $this->getGlobalKeyWord($user, $systemOptions);
        $tab2 = [
            '[[' . self::GLOBAL_URL_CHANGE_PASSWORD . ']]' => $url . $urlPath,
            '[[' . self::URL_TIME . ']]' => $minutes,
        ];

        $tab3 = $this->getAdminLoginAction($admin);
        $tab = array_merge($tab, $tab2, $tab3);
        return $this->formatReturnValue($tab);
    }
}
