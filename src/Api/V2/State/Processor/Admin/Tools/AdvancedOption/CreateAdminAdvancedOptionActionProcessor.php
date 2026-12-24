<?php

declare(strict_types=1);
/**
 * Action des options avancées : changement d'environnement ou remise à zéro de la base
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\State\Processor\Admin\Tools\AdvancedOption;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\ConflictException;
use App\Api\V2\Exception\InternalServerErrorException;
use App\Api\V2\Input\Admin\Tools\AdvancedOption\CreateAdvancedOptionActionInput;
use App\Api\V2\Resource\Admin\Tools\AdvancedOption\AdminAdvancedOptionAction;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Enum\Admin\System\ActionLog\ActionLogAction;
use App\Enum\Admin\Tools\AdvancedOption\AdvancedOptionAction;
use App\Service\Api\Admin\Tools\AdvancedOption\AdvancedOptionRunner;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Contracts\Translation\TranslatorInterface;

final class CreateAdminAdvancedOptionActionProcessor extends AbstractAdminProcessor
{
    public function __construct(
        private readonly AdvancedOptionRunner $runner,
        private readonly KernelInterface $kernel,
        private readonly Connection $connection,
        private readonly UrlGeneratorInterface $router,
        private readonly LoggerInterface $logger,
        private readonly TranslatorInterface $optionTranslator,
    ) {}

    /**
     * Journalisée avant d'être lancée : une remise à zéro efface le journal
     * @return bool
     */
    protected function isLogged(): bool
    {
        return false;
    }

    /**
     * @param CreateAdvancedOptionActionInput $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminAdvancedOptionAction
     * @throws \Throwable
     */
    protected function write(
        mixed $data,
        Operation $operation,
        array $uriVariables,
        array $context,
    ): AdminAdvancedOptionAction {
        $action = AdvancedOptionAction::tryFromSlug($data->action) ?? AdvancedOptionAction::SWITCH_ENVIRONMENT;
        $this->checkAllowed($action);
        if ($action->isDestructive() && $data->confirmation !== $this->connection->getDatabase()) {
            $message = $this->optionTranslator->trans(
                'advanced_options.validation.confirmation',
                domain: 'advanced_options',
            );
            throw new ValidationException(
                new ConstraintViolationList([
                    new ConstraintViolation($message, $message, [], $data, 'confirmation', $data->confirmation),
                ]),
            );
        }

        $this->log(
            $operation,
            ActionLogAction::UPDATE->value,
            (string) $operation->getShortName(),
            null,
            $action->getSlug(),
        );
        try {
            $this->runner->run($action);
        } catch (\Throwable $exception) {
            $this->logger->error('Échec de l\'action ' . $action->getSlug() . ' des options avancées', [
                'exception' => $exception,
            ]);
            throw new InternalServerErrorException(
                $this->optionTranslator->trans('advanced_options.error.action_failed', domain: 'advanced_options'),
            );
        }

        $result = new AdminAdvancedOptionAction();
        $result->action = $action->getSlug();
        $result->redirect = $this->getRedirect($action, (string) $context['request']?->getLocale());
        return $result;
    }

    /**
     * Refus en 409 d'une action que l'installation ne permet pas
     * @param AdvancedOptionAction $action
     * @return void
     * @throws \Throwable
     */
    private function checkAllowed(AdvancedOptionAction $action): void
    {
        $key = match (true) {
            $action === AdvancedOptionAction::SWITCH_ENVIRONMENT && !$this->runner->isEnvironmentEditable()
                => 'advanced_options.error.environment_not_editable',
            $action->isDestructive() && !$this->kernel->isDebug() => 'advanced_options.error.debug_required',
            $action === AdvancedOptionAction::RESET_DATA && !$this->runner->isFixturesLoadable()
                => 'advanced_options.error.fixtures_refused',
            $action === AdvancedOptionAction::RESET_DATABASE && !$this->runner->isInstallationReopenable()
                => 'advanced_options.error.installation_not_reopenable',
            default => null,
        };
        if ($key !== null) {
            throw new ConflictException($this->optionTranslator->trans($key, domain: 'advanced_options'));
        }
    }

    /**
     * Adresse à ouvrir après l'action
     * @param AdvancedOptionAction $action
     * @param string $locale langue de la page de connexion
     * @return string|null
     */
    private function getRedirect(AdvancedOptionAction $action, string $locale): ?string
    {
        return match ($action) {
            AdvancedOptionAction::SWITCH_ENVIRONMENT => null,
            AdvancedOptionAction::RESET_DATA => $this->router->generate('auth_user_login', ['_locale' => $locale]),
            AdvancedOptionAction::RESET_DATABASE => $this->router->generate('front_no_local'),
        };
    }
}
