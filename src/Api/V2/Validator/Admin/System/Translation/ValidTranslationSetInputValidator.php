<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Contrôle des traductions envoyées : au moins une, clés du domaine sans doublon, valeurs acceptées par le module
 */

namespace App\Api\V2\Validator\Admin\System\Translation;

use App\Api\V2\Input\Admin\System\Translation\UpdateTranslationSetInput;
use App\Api\V2\Resource\Admin\System\Translation\AdminTranslationSet;
use App\Api\V2\Validator\AbstractTranslatedInputValidator;
use App\Service\Api\Admin\System\Translation\ApiAdminTranslationService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

use function Symfony\Component\Translation\t;

final class ValidTranslationSetInputValidator extends AbstractTranslatedInputValidator
{
    public function __construct(
        private readonly ApiAdminTranslationService $translationService,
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
        if (!($constraint instanceof ValidTranslationSetInput)) {
            throw new UnexpectedTypeException($constraint, ValidTranslationSetInput::class);
        }
        if (!($value instanceof UpdateTranslationSetInput)) {
            return;
        }

        if ($value->messages === []) {
            $this->addViolation(t('translation.error.messages_empty', domain: 'translation'), 'messages');
            return;
        }
        $set = $this->requestStack->getCurrentRequest()?->attributes->get('previous_data');
        if (!($set instanceof AdminTranslationSet)) {
            return;
        }

        $seen = [];
        foreach (array_values($value->messages) as $i => $message) {
            $path = 'messages[' . $i . ']';
            if (isset($seen[$message->key])) {
                $this->addViolation(t('translation.error.key_duplicate', domain: 'translation'), $path . '.key');
                continue;
            }
            $seen[$message->key] = true;
            $error = $this->translationService->validateValue(
                $set->domain,
                $set->locale,
                $message->key,
                $message->value,
            );
            if ($error !== null) {
                $field = $error->getMessage() === 'translation.error.key_unknown' ? '.key' : '.value';
                $this->addViolation($error, $path . $field);
            }
        }
    }
}
