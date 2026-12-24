<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.5
 * Service lier à l'objet mail
 */

namespace App\Service\Admin\System;

use App\Entity\Admin\System\Mail;
use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Admin\AppAdminService;
use App\Service\Global\MarkdownService;
use App\Service\Admin\System\Mail\KeyWord;
use App\Enum\Admin\System\Mail\MailTemplate;
use League\CommonMark\Exception\CommonMarkException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use App\Enum\Admin\System\Mail\MailKey;

class MailService extends AppAdminService
{
    /**
     * Clé FROM
     * @const string
     */
    public const FROM = 'from';

    /**
     * Clé TO
     * @const string
     */
    public const TO = 'to';

    /**
     * Clé CC
     * @const string
     */
    public const CC = 'cc';

    /**
     * Clé BCC
     * @const string
     */
    public const BCC = 'bcc';

    /**
     * Clé REPLY_TO
     * @const string
     */
    public const REPLY_TO = 'reply_to';

    /**
     * Clé TEMPLATE
     * @const string
     */
    public const TEMPLATE = 'template';

    /**
     * Clé CONTENT
     * @const string
     */
    public const CONTENT = 'content';

    /**
     * Clé TITLE
     * @const string
     */
    public const TITLE = 'title';

    /**
     * Clé BODY
     * @const string
     */
    public const BODY = 'body';

    /**
     * Clé LOCALE, langue des liens internes du contenu
     * @const string
     */
    public const LOCALE = 'locale';

    /**
     * Permet d'envoyer un email avec le contenu présent dans Mail
     * @param array $params Tableau d'options contenant <br />
     *  title => string - titre de l'email <br />
     *  body => array - optionnel - Contenu à ajouter en plus de content directement dans le body du mail
     * (doit être présent dans le template) <br />
     *  content => string - Contenu de l'email <br />
     *  from => string || array  - optionnel - Si non défini alors la valeur de mail_from sera utilisée<br/>
     *  to => string || array <br/>
     *  cc =>  string || array  - optionnel<br/>
     *  bcc => string || array - optionnel <br/>
     *  reply_to => string || array - optionnel - Si non défini alors la valeur de mail_reply_to sera utilisée<br/>
     *  template => string <br />
     *  locale => string - optionnel - langue des liens internes, langue courante si non défini <br />
     * @return void
     * @throws CommonMarkException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws TransportExceptionInterface
     */
    public function sendMail(array $params): void
    {
        $this->getMailer()->send($this->buildEmail($params));
    }

    /**
     * Construit l'email sans l'envoyer, paramètres décrits par sendMail()
     * @param array $params
     * @return TemplatedEmail
     * @throws CommonMarkException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function buildEmail(array $params): TemplatedEmail
    {
        $systemOptions = $this->getSystemOptions();

        $to = $this->getParamsValue($params, self::TO);
        $from = $this->getParamsValue($params, self::FROM);
        $replyTo = $this->getParamsValue($params, self::REPLY_TO);
        $template = $this->getParamsValue($params, self::TEMPLATE);
        $content = $this->getParamsValue($params, self::CONTENT);
        $title = $this->getParamsValue($params, self::TITLE);
        $body = $this->getParamsValue($params, self::BODY);
        $signature = $systemOptions->string(SystemOption::MAIL_SIGNATURE);

        // Liens internes résolus et urls absolues : un email est lu hors du site
        $content = $this->getMarkdownEditorService()->parseMarkdown(
            (string) $content,
            $params[self::LOCALE] ?? null,
            true,
        );
        $markdown = new MarkdownService();
        $content = $markdown->convertMarkdownToMailHtml($content);
        $text = $markdown->convertMailHtmlToText(
            '<p>' . htmlspecialchars((string) $title) . '</p>' . $content . $signature,
        );

        $body = array_merge((array) $body, [
            'content' => $content,
            'signature' => $signature,
            'title' => (string) $title,
            'locale' => $params[self::LOCALE] ?? null,
        ]);

        $email = (new TemplatedEmail())
            ->from(...$this->toAddresses($from))
            ->to(...$this->toAddresses($to))
            ->replyTo(...$this->toAddresses($replyTo))
            ->subject((string) $title)
            ->htmlTemplate($template)
            ->text($text)
            ->context($body);

        $cc = $this->getParamsValue($params, self::CC);
        if ($cc !== null) {
            $email->cc(...$this->toAddresses($cc));
        }

        $bcc = $this->getParamsValue($params, self::BCC);
        if ($bcc !== null) {
            $email->bcc(...$this->toAddresses($bcc));
        }
        return $email;
    }

    /**
     * Convertit une ou plusieurs adresses en liste utilisable par les méthodes variadiques de TemplatedEmail
     * @param string|array|null $addresses
     * @return array
     */
    private function toAddresses(string|array|null $addresses): array
    {
        return array_values((array) $addresses);
    }

    /**
     * Permet de renvoyer la valeur d'un paramètre d'envoi en fonction de sa clé,
     * FROM et REPLY_TO prennent la valeur de l'option système si non définis
     * @param array $params
     * @param string $key
     * @return string|array|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getParamsValue(array $params, string $key): string|array|null
    {
        $value = $params[$key] ?? null;
        if ($value !== null && $value !== '' && $value !== []) {
            return $value;
        }

        $systemOptions = $this->getSystemOptions();
        return match ($key) {
            self::FROM => $systemOptions->string(SystemOption::MAIL_FROM),
            self::REPLY_TO => $systemOptions->string(SystemOption::MAIL_REPLY_TO),
            default => null,
        };
    }

    /**
     * Retourne une entité Mail en fonction de sa clé
     * @param String $key
     * @return Mail
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getByKey(string $key): Mail
    {
        $repo = $this->getRepository(Mail::class);
        return $repo->findByKey($key);
    }

    /**
     * Retourne la liste des paramètres pour l'envoi d'un email sous la forme d'un tableau
     * en fonction de la clé d'un email et de la langue demandée (langue du système par défaut)
     * @param Mail $mail
     * @param array $tabKeyWord
     * @param string|null $locale si null, la langue par défaut du système est utilisée
     * @return array <br />[<br />
     * MailService::TITLE => titre du mail en fonction de la langue, <br />
     * MailService::CONTENT => contenu du mail avec le tableau de keyword, <br />
     * MailService::TO => '', <br />
     * MailService::TEMPLATE => MailTemplate::SIMPLE->value, <br />
     * MailService::LOCALE => langue de la traduction utilisée <br />
     * ]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getDefaultParams(Mail $mail, array $tabKeyWord, ?string $locale = null): array
    {
        $locale ??= $this->getSystemOptions()->defaultLanguage();

        $mailTranslation = $mail->getMailTranslationByLocale($locale) ?? $mail->getMailTranslations()->first();
        if ($mailTranslation === false) {
            throw new \LogicException(sprintf('Aucune traduction pour l\'email "%s"', $mail->getKey()));
        }

        return [
            MailService::TITLE => $this->replaceKeyWordsInTitle((string) $mailTranslation->getTitle(), $tabKeyWord),
            MailService::CONTENT => $this->replaceKeyWords($mailTranslation->getContent(), $tabKeyWord),
            MailService::TO => '',
            MailService::TEMPLATE => MailTemplate::SIMPLE->value,
            MailService::LOCALE => $mailTranslation->getLocale(),
        ];
    }

    /**
     * Remplace les mots clés [[...]] d'un contenu par leurs valeurs
     * @param string $content
     * @param array $tabKeyWord tableau issu de KeyWord (clés KeyWord::KEY_SEARCH et KeyWord::KEY_REPLACE)
     * @return string
     */
    public function replaceKeyWords(string $content, array $tabKeyWord): string
    {
        return str_replace($tabKeyWord[KeyWord::KEY_SEARCH], $tabKeyWord[KeyWord::KEY_REPLACE], $content);
    }

    /**
     * Remplace les mots clés [[...]] de l'objet d'un email par leurs valeurs sans échappement Markdown
     * @param string $title
     * @param array $tabKeyWord tableau issu de KeyWord (clés KeyWord::KEY_SEARCH et KeyWord::KEY_REPLACE_PLAIN)
     * @return string
     */
    public function replaceKeyWordsInTitle(string $title, array $tabKeyWord): string
    {
        return str_replace($tabKeyWord[KeyWord::KEY_SEARCH], $tabKeyWord[KeyWord::KEY_REPLACE_PLAIN], $title);
    }

    /**
     * Retourne le tableau de mots clés d'un email de démo, rempli avec les données de l'utilisateur courant
     * @param Mail $mail
     * @param User $user utilisateur qui reçoit l'email de démo (sert aussi d'administrateur fictif)
     * @return array
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getDemoKeyWords(Mail $mail, User $user): array
    {
        $systemOptions = $this->getSystemOptions();
        $url = $this->getRouter()->generate('front_no_local');
        $keyWord = new KeyWord($mail->getKey());

        return match ($mail->getKey()) {
            MailKey::CHANGE_PASSWORD->value => $keyWord->getMailChangePassword($user, $url, $systemOptions),
            MailKey::ACCOUNT_ADM_DISABLE->value => $keyWord->getTabMailAccountAdmDisabled($user, $user, $systemOptions),
            MailKey::ACCOUNT_ADM_ENABLE->value => $keyWord->getTabMailAccountAdmEnabled($user, $user, $systemOptions),
            MailKey::CREATE_ACCOUNT_ADM->value => $keyWord->getTabMailCreateAccountAdm(
                $user,
                $user,
                $url,
                $systemOptions,
            ),
            MailKey::SELF_DISABLED_ACCOUNT->value => $keyWord->getTabMailSelfDisabled($user, $systemOptions),
            MailKey::SELF_DELETE_ACCOUNT->value => $keyWord->getTabMailSelfDelete($user, $systemOptions),
            MailKey::SELF_ANONYMOUS_ACCOUNT->value => $keyWord->getTabMailSelfAnonymous($user, $systemOptions),
            MailKey::RESET_PASSWORD->value => $keyWord->getTabMailResetPassword($user, $user, $url, $systemOptions),
            default => [
                KeyWord::KEY_SEARCH => [],
                KeyWord::KEY_REPLACE => [],
                KeyWord::KEY_REPLACE_PLAIN => [],
            ],
        };
    }
}
