<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Emails : liste, lecture, modification, envoi de test et aperçu des emails envoyés par le CMS
 */

namespace App\Service\Api\Admin\System\Mail;

use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\System\Mail;
use App\Entity\Admin\System\MailTranslation;
use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Mail\MailKey;
use App\Enum\Admin\System\User\Role;
use App\Service\Admin\System\Mail\KeyWord;
use App\Service\Admin\System\MailService;
use App\Service\Api\AppApiService;
use League\CommonMark\Exception\CommonMarkException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\BodyRendererInterface;
use Symfony\Contracts\Service\Attribute\Required;

class ApiAdminMailService extends AppApiService
{
    private MailService $mailService;

    private BodyRendererInterface $bodyRenderer;

    private TransportInterface $transport;

    /**
     * @param MailService $mailService
     * @param BodyRendererInterface $bodyRenderer
     * @param TransportInterface $transport
     * @return void
     */
    #[Required]
    public function setMailServices(
        MailService $mailService,
        BodyRendererInterface $bodyRenderer,
        TransportInterface $transport,
    ): void {
        $this->mailService = $mailService;
        $this->bodyRenderer = $bodyRenderer;
        $this->transport = $transport;
    }

    /**
     * Emails de MailKey filtrés, triés et découpés selon la requête ; titre et description sont traduits, la
     * recherche et le tri se font donc après lecture
     * @param AdminCollectionQuery $query
     * @return array{items: Mail[], total: int}
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getCollection(AdminCollectionQuery $query): array
    {
        $mails = array_values(
            array_filter(
                $this->getRepository(Mail::class)->findBy(['key' => array_column(MailKey::cases(), 'value')]),
                fn(Mail $mail) => $this->matches($mail, $query->search),
            ),
        );

        $field = $query->orderField ?? 'id';
        $direction = $query->orderField === null || $query->orderDirection === \SortDirection::Ascending ? 1 : -1;
        usort(
            $mails,
            fn(Mail $a, Mail $b) => $direction * ($this->sortValue($a, $field) <=> $this->sortValue($b, $field)),
        );

        return [
            'items' => array_slice($mails, ($query->page - 1) * $query->limit, $query->limit),
            'total' => count($mails),
        ];
    }

    /**
     * Email de MailKey, null pour un identifiant inconnu
     * @param int $id
     * @return Mail|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function find(int $id): ?Mail
    {
        $mail = $this->findOneById(Mail::class, $id);
        return $mail instanceof Mail && MailKey::tryFrom((string) $mail->getKey()) !== null ? $mail : null;
    }

    /**
     * Libellé de l'email dans la langue de l'interface
     * @param Mail $mail
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getTitle(Mail $mail): string
    {
        return $this->getTranslator()->trans((string) $mail->getTitle());
    }

    /**
     * Description de l'email dans la langue de l'interface
     * @param Mail $mail
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getDescription(Mail $mail): string
    {
        return $this->getTranslator()->trans((string) $mail->getDescription());
    }

    /**
     * Mots-clés de l'email et leur libellé
     * @param Mail $mail
     * @return array<string, string>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getKeyWords(Mail $mail): array
    {
        $keyWords = [];
        foreach ((new KeyWord((string) $mail->getKey()))->getKeys() as $key) {
            $keyWords[$key] = $this->getTranslator()->trans('mail.keyword.' . $key);
        }
        return $keyWords;
    }

    /**
     * Droit de modifier l'email : le lien de choix du mot de passe est réservé au super administrateur
     * @param Mail $mail
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function canEdit(Mail $mail): bool
    {
        return !(new KeyWord((string) $mail->getKey()))->hasPasswordLink() ||
            $this->getSecurity()->isGranted(Role::SUPER_ADMIN->value);
    }

    /**
     * Mots-clés [[…]] du texte qui n'appartiennent pas à l'email
     * @param Mail $mail
     * @param string $content
     * @return string[]
     */
    public function getUnknownKeyWords(Mail $mail, string $content): array
    {
        preg_match_all('/\[\[([^\[\]]+)\]\]/', $content, $matches);
        $known = (new KeyWord((string) $mail->getKey()))->getKeys();
        return array_values(array_unique(array_diff($matches[1], $known)));
    }

    /**
     * Enregistre l'objet et le texte de chaque langue envoyée
     * @param Mail $mail
     * @param array<string, array{title: string, content: string}> $translations par langue
     * @return Mail
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function update(Mail $mail, array $translations): Mail
    {
        foreach ($translations as $locale => $values) {
            $translation = $mail->getMailTranslationByLocale($locale);
            if ($translation === null) {
                $translation = (new MailTranslation())->setLocale($locale);
                $mail->addMailTranslation($translation);
            }
            $translation->setTitle(trim($values['title']))->setContent($values['content']);
        }
        $mail->setUpdateAt(new \DateTimeImmutable());
        $this->save($mail);
        return $mail;
    }

    /**
     * Envoie l'email à l'utilisateur avec ses propres valeurs pour les mots-clés ; un objet ou un texte fourni
     * remplace celui qui est enregistré. L'envoi passe par le transport, hors file d'attente, pour signaler son échec
     * @param Mail $mail
     * @param User $user
     * @param string $locale
     * @param string|null $title
     * @param string|null $content
     * @return bool faux quand le transport refuse l'envoi
     * @throws CommonMarkException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function sendTest(Mail $mail, User $user, string $locale, ?string $title, ?string $content): bool
    {
        try {
            $this->transport->send(
                $this->mailService->buildEmail($this->getTestParams($mail, $user, $locale, $title, $content)),
            );
        } catch (TransportExceptionInterface $exception) {
            $this->getLogger()->error($exception->getMessage());
            return false;
        }
        return true;
    }

    /**
     * HTML de l'email rendu dans son gabarit, avec les valeurs de l'utilisateur pour les mots-clés
     * @param Mail $mail
     * @param User $user
     * @param string $locale
     * @param string|null $title
     * @param string|null $content
     * @return array{subject: string, html: string}
     * @throws CommonMarkException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function renderPreview(Mail $mail, User $user, string $locale, ?string $title, ?string $content): array
    {
        $email = $this->mailService->buildEmail($this->getTestParams($mail, $user, $locale, $title, $content));
        $this->bodyRenderer->render($email);
        return ['subject' => (string) $email->getSubject(), 'html' => (string) $email->getHtmlBody()];
    }

    /**
     * @param Mail $mail
     * @param User $user
     * @param string $locale
     * @param string|null $title
     * @param string|null $content
     * @return array
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getTestParams(Mail $mail, User $user, string $locale, ?string $title, ?string $content): array
    {
        $tabKeyWord = $this->mailService->getDemoKeyWords($mail, $user);
        $params = $this->mailService->getDefaultParams($mail, $tabKeyWord, $locale);
        if ($title !== null && trim($title) !== '') {
            $params[MailService::TITLE] = $this->mailService->replaceKeyWordsInTitle(trim($title), $tabKeyWord);
        }
        if ($content !== null && trim($content) !== '') {
            $params[MailService::CONTENT] = $this->mailService->replaceKeyWords($content, $tabKeyWord);
        }
        $params[MailService::TO] = (string) $user->getEmail();
        return $params;
    }

    /**
     * @param Mail $mail
     * @param string|null $search
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function matches(Mail $mail, ?string $search): bool
    {
        if ($search === null || trim($search) === '') {
            return true;
        }
        return mb_stripos($this->getTitle($mail), trim($search)) !== false ||
            mb_stripos($this->getDescription($mail), trim($search)) !== false;
    }

    /**
     * @param Mail $mail
     * @param string $field
     * @return int|string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function sortValue(Mail $mail, string $field): int|string
    {
        return match ($field) {
            'title' => mb_strtolower($this->getTitle($mail)),
            'updatedAt' => (int) $mail->getUpdateAt()?->getTimestamp(),
            default => (int) $mail->getId(),
        };
    }
}
