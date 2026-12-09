<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Valide UpdateAccountInput, CreateAccountAvatarInput et UpdateAccountPasswordInput
 */

namespace App\Api\V2\Validator\Admin\System\Account;

use App\Api\V2\Input\Admin\System\Account\CreateAccountAvatarInput;
use App\Api\V2\Input\Admin\System\Account\UpdateAccountInput;
use App\Api\V2\Input\Admin\System\Account\UpdateAccountPasswordInput;
use App\Api\V2\Security\CurrentUserResolver;
use App\Api\V2\Validator\AbstractTranslatedInputValidator;
use App\Service\Api\Admin\System\User\ApiAdminAccountService;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use function Symfony\Component\Translation\t;

final class ValidAccountInputValidator extends AbstractTranslatedInputValidator
{
    /**
     * Longueur maximale du login, du prénom et du nom
     * @var int
     */
    private const int NAME_MAX_LENGTH = 100;

    /**
     * Longueur maximale de la présentation
     * @var int
     */
    private const int DESCRIPTION_MAX_LENGTH = 255;

    public function __construct(
        private readonly ApiAdminAccountService $accountService,
        private readonly CurrentUserResolver $currentUserResolver,
    ) {}

    /**
     * @param mixed $value
     * @param Constraint $constraint
     * @return void
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!($constraint instanceof ValidAccountInput)) {
            throw new UnexpectedTypeException($constraint, ValidAccountInput::class);
        }
        match (true) {
            $value instanceof UpdateAccountInput => $this->validateProfile($value),
            $value instanceof CreateAccountAvatarInput => $this->validateAvatar($value),
            $value instanceof UpdateAccountPasswordInput => $this->validatePassword($value),
            default => null,
        };
    }

    /**
     * @param UpdateAccountInput $input
     * @return void
     */
    private function validateProfile(UpdateAccountInput $input): void
    {
        foreach (['login', 'firstname', 'lastname'] as $field) {
            if (mb_strlen(trim((string) $input->$field)) > self::NAME_MAX_LENGTH) {
                $this->addViolation(t('user.error.length', ['{max}' => self::NAME_MAX_LENGTH], 'user'), $field);
            }
        }
        if (mb_strlen(trim((string) $input->description)) > self::DESCRIPTION_MAX_LENGTH) {
            $this->addViolation(
                t('user.error.length', ['{max}' => self::DESCRIPTION_MAX_LENGTH], 'user'),
                'description',
            );
        }
        if ($input->disabled === false) {
            $this->addViolation(t('user.error.disabled_value', domain: 'user'), 'disabled');
        }
    }

    /**
     * @param CreateAccountAvatarInput $input
     * @return void
     */
    private function validateAvatar(CreateAccountAvatarInput $input): void
    {
        $file = $input->file;
        if (
            $file === null ||
            !$file->isValid() ||
            !isset(ApiAdminAccountService::AVATAR_TYPES[(string) $file->getMimeType()])
        ) {
            $this->addViolation(t('user.error.avatar_type', domain: 'user'), 'file');
        } elseif ((int) $file->getSize() > ApiAdminAccountService::AVATAR_MAX_SIZE) {
            $this->addViolation(t('user.error.avatar_size', domain: 'user'), 'file');
        }
    }

    /**
     * Mot de passe actuel exact, une violation par règle manquante du nouveau
     * @param UpdateAccountPasswordInput $input
     * @return void
     */
    private function validatePassword(UpdateAccountPasswordInput $input): void
    {
        $user = $this->currentUserResolver->getUser();
        if ($user === null || !$this->accountService->isCurrentPassword($user, $input->currentPassword)) {
            $this->addViolation(t('user.error.password_current', domain: 'user'), 'currentPassword');
        }
        foreach ($this->accountService->getMissingPasswordRules($input->password) as $rule) {
            $message = match ($rule) {
                'length' => t('user.error.password_rule.length', domain: 'user'),
                'uppercase' => t('user.error.password_rule.uppercase', domain: 'user'),
                'lowercase' => t('user.error.password_rule.lowercase', domain: 'user'),
                'digit' => t('user.error.password_rule.digit', domain: 'user'),
                default => t('user.error.password_rule.special', domain: 'user'),
            };
            $this->addViolation($message, 'password');
        }
    }
}
