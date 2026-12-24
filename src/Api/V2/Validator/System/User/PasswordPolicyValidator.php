<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Valide PasswordPolicy avec les règles de UserService::PASSWORD_RULES
 */

namespace App\Api\V2\Validator\System\User;

use App\Service\Admin\System\User\UserService;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use function Symfony\Component\Translation\t;

final class PasswordPolicyValidator extends ConstraintValidator
{
    public function __construct(private readonly UserService $userService) {}

    /**
     * @param mixed $value
     * @param Constraint $constraint
     * @return void
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!($constraint instanceof PasswordPolicy)) {
            throw new UnexpectedTypeException($constraint, PasswordPolicy::class);
        }
        foreach ($this->userService->getMissingPasswordRules((string) $value) as $rule) {
            $message = match ($rule) {
                'length' => t('user.error.password_rule.length', domain: 'user'),
                'uppercase' => t('user.error.password_rule.uppercase', domain: 'user'),
                'lowercase' => t('user.error.password_rule.lowercase', domain: 'user'),
                'digit' => t('user.error.password_rule.digit', domain: 'user'),
                default => t('user.error.password_rule.special', domain: 'user'),
            };
            $this->context
                ->buildViolation($message->getMessage())
                ->setTranslationDomain($message->getDomain())
                ->addViolation();
        }
    }
}
