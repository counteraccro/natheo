<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Valide CreateApiTokenInput et UpdateApiTokenInput
 */

namespace App\Api\V2\Validator\Admin\System\ApiToken;

use App\Api\V2\Input\Admin\System\ApiToken\CreateApiTokenInput;
use App\Api\V2\Input\Admin\System\ApiToken\UpdateApiTokenInput;
use App\Api\V2\Resource\Admin\System\ApiToken\AdminApiToken;
use App\Api\V2\Validator\AbstractTranslatedInputValidator;
use App\Enum\Admin\System\ApiToken\ApiTokenRole;
use App\Enum\Admin\System\ApiToken\ApiTokenScope;
use App\Service\Api\Admin\System\ApiToken\ApiAdminApiTokenService;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use function Symfony\Component\Translation\t;

final class ValidApiTokenInputValidator extends AbstractTranslatedInputValidator
{
    /**
     * Longueur maximale du nom
     * @var int
     */
    private const int NAME_MAX_LENGTH = 255;

    public function __construct(
        private readonly ApiAdminApiTokenService $apiTokenService,
        private readonly RequestStack $requestStack,
    ) {}

    /**
     * @param mixed $value
     * @param Constraint $constraint
     * @return void
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!($constraint instanceof ValidApiTokenInput)) {
            throw new UnexpectedTypeException($constraint, ValidApiTokenInput::class);
        }
        if (!($value instanceof CreateApiTokenInput) && !($value instanceof UpdateApiTokenInput)) {
            return;
        }

        if ($value->name !== null) {
            $name = trim($value->name);
            if ($name === '') {
                $this->addViolation(t('api_token.error.name_blank', domain: 'api_token'), 'name');
            } elseif (mb_strlen($name) > self::NAME_MAX_LENGTH) {
                $this->addViolation(
                    t('api_token.error.name_length', ['{max}' => self::NAME_MAX_LENGTH], 'api_token'),
                    'name',
                );
            }
        }

        $scope =
            $value instanceof CreateApiTokenInput
                ? ApiTokenScope::tryFromSlug($value->scope)
                : ApiTokenScope::tryFromSlug($this->getEditedToken()?->scope);
        if ($value instanceof CreateApiTokenInput && $scope === null) {
            $this->addViolation(t('api_token.error.scope_invalid', domain: 'api_token'), 'scope');
        }
        $this->validateRole($value->role, $scope, $value instanceof CreateApiTokenInput);

        if (
            $value->expiresAt !== null &&
            $value->expiresAt !== '' &&
            !$this->isStoredExpiresAt($value) &&
            $this->apiTokenService->parseExpiresAt($value->expiresAt) === null
        ) {
            $this->addViolation(t('api_token.error.expires_at', domain: 'api_token'), 'expiresAt');
        }
    }

    /**
     * Rôle obligatoire et connu pour un token public créé, absent pour un token du back-office
     * @param string|null $role
     * @param ApiTokenScope|null $scope
     * @param bool $create
     * @return void
     */
    private function validateRole(?string $role, ?ApiTokenScope $scope, bool $create): void
    {
        if ($scope === ApiTokenScope::BACK_OFFICE && $role !== null) {
            $this->addViolation(t('api_token.error.role_back_office', domain: 'api_token'), 'role');
        } elseif ($scope === ApiTokenScope::PUBLIC && ($role !== null || $create)) {
            if (ApiTokenRole::tryFromSlug($role) === null) {
                $this->addViolation(t('api_token.error.role_invalid', domain: 'api_token'), 'role');
            }
        }
    }

    /**
     * Date déjà enregistrée sur le token modifié, acceptée même passée
     * @param CreateApiTokenInput|UpdateApiTokenInput $value
     * @return bool
     */
    private function isStoredExpiresAt(CreateApiTokenInput|UpdateApiTokenInput $value): bool
    {
        if (!($value instanceof UpdateApiTokenInput)) {
            return false;
        }
        $stored = $this->getEditedToken()?->expiresAt;
        return $stored !== null && substr($stored, 0, 10) === $value->expiresAt;
    }

    /**
     * Token modifié, lu par le provider avant la désérialisation de l'entrée
     * @return AdminApiToken|null
     */
    private function getEditedToken(): ?AdminApiToken
    {
        $previous = $this->requestStack->getCurrentRequest()?->attributes->get('previous_data');
        return $previous instanceof AdminApiToken ? $previous : null;
    }
}
