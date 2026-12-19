<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Valide UpdateMailInput et CreateMailTestInput : langues du site, objet et texte remplis, mots-clés de l'email
 */

namespace App\Api\V2\Validator\Admin\System\Mail;

use App\Api\V2\Input\Admin\System\Mail\CreateMailTestInput;
use App\Api\V2\Input\Admin\System\Mail\UpdateMailInput;
use App\Api\V2\Resource\Admin\System\Mail\AdminMail;
use App\Api\V2\Validator\AbstractTranslatedInputValidator;
use App\Entity\Admin\System\Mail;
use App\Service\Api\Admin\System\Mail\ApiAdminMailService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use function Symfony\Component\Translation\t;

final class ValidMailInputValidator extends AbstractTranslatedInputValidator
{
    /**
     * Longueur maximale de l'objet
     * @var int
     */
    private const int TITLE_MAX_LENGTH = 255;

    public function __construct(
        private readonly ApiAdminMailService $mailService,
        private readonly RequestStack $requestStack,
    ) {}

    /**
     * @param mixed $value
     * @param Constraint $constraint
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!($constraint instanceof ValidMailInput)) {
            throw new UnexpectedTypeException($constraint, ValidMailInput::class);
        }
        match (true) {
            $value instanceof UpdateMailInput => $this->validateUpdate($value),
            $value instanceof CreateMailTestInput => $this->validateTest($value),
            default => null,
        };
    }

    /**
     * @param UpdateMailInput $input
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function validateUpdate(UpdateMailInput $input): void
    {
        $previous = $this->requestStack->getCurrentRequest()?->attributes->get('previous_data');
        $mail = $previous instanceof AdminMail ? $this->mailService->find($previous->id) : null;
        $locales = $this->mailService->getLocales();
        $seen = [];
        foreach (array_values($input->translations ?? []) as $i => $translation) {
            $path = 'translations[' . $i . ']';
            if (!in_array($translation->locale, $locales, true)) {
                $this->addViolation(
                    t('mail.error.locale', ['{locale}' => $translation->locale], 'mail'),
                    $path . '.locale',
                );
                continue;
            }
            if (isset($seen[$translation->locale])) {
                $this->addViolation(
                    t('mail.error.locale_duplicate', ['{locale}' => $translation->locale], 'mail'),
                    $path . '.locale',
                );
                continue;
            }
            $seen[$translation->locale] = true;
            $this->validateTitle($translation->title, $path . '.title', true);
            if (trim($translation->content) === '') {
                $this->addViolation(t('mail.error.content_blank', domain: 'mail'), $path . '.content');
            }
            $this->validateKeyWords($mail, $translation->title, $path . '.title');
            $this->validateKeyWords($mail, $translation->content, $path . '.content');
        }
    }

    /**
     * @param CreateMailTestInput $input
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function validateTest(CreateMailTestInput $input): void
    {
        if (!in_array($input->locale, $this->mailService->getLocales(), true)) {
            $this->addViolation(t('mail.error.locale', ['{locale}' => $input->locale], 'mail'), 'locale');
        }
        $mail = $input->mail === null ? null : $this->mailService->find($input->mail->id);
        if ($input->title !== null) {
            $this->validateTitle($input->title, 'title', false);
            $this->validateKeyWords($mail, $input->title, 'title');
        }
        if ($input->content !== null) {
            $this->validateKeyWords($mail, $input->content, 'content');
        }
    }

    /**
     * @param string $title
     * @param string $path
     * @param bool $required
     * @return void
     */
    private function validateTitle(string $title, string $path, bool $required): void
    {
        $title = trim($title);
        if ($required && $title === '') {
            $this->addViolation(t('mail.error.title_blank', domain: 'mail'), $path);
        } elseif (mb_strlen($title) > self::TITLE_MAX_LENGTH) {
            $this->addViolation(t('mail.error.title_length', ['{max}' => self::TITLE_MAX_LENGTH], 'mail'), $path);
        }
    }

    /**
     * Une violation par mot-clé inconnu de l'email
     * @param Mail|null $mail
     * @param string $text
     * @param string $path
     * @return void
     */
    private function validateKeyWords(?Mail $mail, string $text, string $path): void
    {
        if ($mail === null) {
            return;
        }
        foreach ($this->mailService->getUnknownKeyWords($mail, $text) as $keyWord) {
            $this->addViolation(
                t('mail.error.keyword_unknown', ['{keyword}' => '[[' . $keyWord . ']]'], 'mail'),
                $path,
            );
        }
    }
}
