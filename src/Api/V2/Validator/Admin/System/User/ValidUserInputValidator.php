<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Valide CreateUserInput et UpdateUserInput
 */

namespace App\Api\V2\Validator\Admin\System\User;

use App\Api\V2\Input\Admin\System\User\CreateUserInput;
use App\Api\V2\Input\Admin\System\User\UpdateUserInput;
use App\Api\V2\Resource\Admin\System\User\AdminUser;
use App\Api\V2\Security\CurrentUserResolver;
use App\Api\V2\Validator\AbstractTranslatedInputValidator;
use App\Enum\Admin\System\User\Role;
use App\Service\Api\Admin\System\User\ApiAdminUserService;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use function Symfony\Component\Translation\t;

final class ValidUserInputValidator extends AbstractTranslatedInputValidator
{
    /**
     * Longueur maximale de l'adresse email
     * @var int
     */
    private const int EMAIL_MAX_LENGTH = 180;

    /**
     * Longueur maximale du login, du prénom et du nom
     * @var int
     */
    private const int NAME_MAX_LENGTH = 100;

    public function __construct(
        private readonly ApiAdminUserService $userService,
        private readonly CurrentUserResolver $currentUserResolver,
        private readonly RequestStack $requestStack,
    ) {}

    /**
     * @param mixed $value
     * @param Constraint $constraint
     * @return void
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!($constraint instanceof ValidUserInput)) {
            throw new UnexpectedTypeException($constraint, ValidUserInput::class);
        }
        if (!($value instanceof CreateUserInput) && !($value instanceof UpdateUserInput)) {
            return;
        }

        if ($value->email !== null) {
            $this->validateEmail(trim($value->email));
        }
        foreach (['login', 'firstname', 'lastname'] as $field) {
            if (mb_strlen(trim((string) $value->$field)) > self::NAME_MAX_LENGTH) {
                $this->addViolation(t('user.error.length', ['{max}' => self::NAME_MAX_LENGTH], 'user'), $field);
            }
        }
        if ($value->role !== null) {
            $this->validateRole($value->role);
        }
    }

    /**
     * @param string $email
     * @return void
     */
    private function validateEmail(string $email): void
    {
        if ($email === '') {
            $this->addViolation(t('user.error.email_blank', domain: 'user'), 'email');
        } elseif (mb_strlen($email) > self::EMAIL_MAX_LENGTH || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->addViolation(t('user.error.email_invalid', domain: 'user'), 'email');
        } elseif ($this->userService->isEmailUsed($email, $this->getEditedUserId())) {
            $this->addViolation(t('user.error.email_used', domain: 'user'), 'email');
        }
    }

    /**
     * Rôle connu ; seul le fondateur donne le rôle super administrateur
     * @param string $slug
     * @return void
     */
    private function validateRole(string $slug): void
    {
        $role = Role::tryFromSlug($slug);
        if ($role === null) {
            $this->addViolation(t('user.error.role_invalid', domain: 'user'), 'role');
        } elseif (!$this->userService->canGiveRole($role, $this->currentUserResolver->getUser())) {
            $this->addViolation(t('user.error.role_founder_only', domain: 'user'), 'role');
        }
    }

    /**
     * Identifiant de l'utilisateur modifié, lu par le provider avant la désérialisation de l'entrée
     * @return int|null
     */
    private function getEditedUserId(): ?int
    {
        $previous = $this->requestStack->getCurrentRequest()?->attributes->get('previous_data');
        return $previous instanceof AdminUser ? $previous->id : null;
    }
}
