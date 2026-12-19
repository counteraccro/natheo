<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Vérifie la saisie d'une option système d'après sa définition, une violation sur value ou translations
 */

namespace App\Api\V2\Validator\Admin\System\SystemOption;

use App\Api\V2\Input\Admin\System\SystemOption\UpdateSystemOptionInput;
use App\Api\V2\Resource\Admin\System\SystemOption\AdminSystemOption;
use App\Service\Admin\Option\OptionDefinition;
use App\Service\Admin\Option\SystemOptions;
use App\Service\Api\Admin\System\SystemOption\ApiAdminSystemOptionService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

use function Symfony\Component\Translation\t;

final class ValidSystemOptionInputValidator extends ConstraintValidator
{
    public function __construct(
        private readonly ApiAdminSystemOptionService $systemOptionService,
        private readonly SystemOptions $systemOptions,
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
        if (!($constraint instanceof ValidSystemOptionInput)) {
            throw new UnexpectedTypeException($constraint, ValidSystemOptionInput::class);
        }
        $previous = $this->requestStack->getCurrentRequest()?->attributes->get('previous_data');
        if (!($value instanceof UpdateSystemOptionInput) || !($previous instanceof AdminSystemOption)) {
            return;
        }
        $definition = $this->systemOptionService->find($previous->id);
        if ($definition === null) {
            return;
        }

        $error = $this->systemOptionService->validate($definition, $value);
        if ($error === null) {
            return;
        }
        $message = $this->getMessage($definition, $error);
        $this->context
            ->buildViolation($message->getMessage(), $message->getParameters())
            ->setTranslationDomain($message->getDomain())
            ->atPath($definition->translatable ? 'translations' : 'value')
            ->addViolation();
    }

    /**
     * Message de l'erreur, la langue par défaut nommée pour un texte traduisible obligatoire
     * @param OptionDefinition $definition
     * @param string $error
     * @return TranslatableMessage
     */
    private function getMessage(OptionDefinition $definition, string $error): TranslatableMessage
    {
        return match ($error) {
            OptionDefinition::ERROR_REQUIRED => $definition->translatable
                ? t(
                    'option_system.error.required_translation',
                    ['locale' => $this->systemOptions->defaultLanguage()],
                    'option_system',
                )
                : t('option_system.error.required', domain: 'option_system'),
            OptionDefinition::ERROR_URL => t('option_system.error.url', domain: 'option_system'),
            OptionDefinition::ERROR_EMAIL => t('option_system.error.email', domain: 'option_system'),
            OptionDefinition::ERROR_CHOICE => t('option_system.error.choice', domain: 'option_system'),
            OptionDefinition::ERROR_LOCALE => t('option_system.error.locale', domain: 'option_system'),
            default => t('option_system.error.value', domain: 'option_system'),
        };
    }
}
