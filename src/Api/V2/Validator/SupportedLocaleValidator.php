<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Valide SupportedLocale
 */

namespace App\Api\V2\Validator;

use App\Service\Global\SupportedLocales;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class SupportedLocaleValidator extends ConstraintValidator
{
    public function __construct(private readonly SupportedLocales $supportedLocales) {}

    /**
     * @param mixed $value
     * @param Constraint $constraint
     * @return void
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!($constraint instanceof SupportedLocale)) {
            throw new UnexpectedTypeException($constraint, SupportedLocale::class);
        }
        if ($value === null || in_array($value, $this->supportedLocales->getAll(), true)) {
            return;
        }
        $this->context
            ->buildViolation($constraint->message->getMessage(), ['{locale}' => (string) $value])
            ->setTranslationDomain($constraint->message->getDomain())
            ->addViolation();
    }
}
