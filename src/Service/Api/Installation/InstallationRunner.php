<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Déroulement de l'installation : état, test de la base et étapes, chacune pouvant être rejouée
 */

namespace App\Service\Api\Installation;

use App\Api\V2\Exception\ConflictException;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\InternalServerErrorException;
use App\Api\V2\Exception\TooManyRequestsException;
use App\Api\V2\Input\Installation\InstallationDatabaseInput;
use App\Api\V2\Input\Installation\InstallationDataInput;
use App\Entity\Admin\System\User;
use App\Enum\Installation\DatabaseStatus;
use App\Enum\Installation\Env;
use App\Enum\Installation\InstallationState;
use App\Enum\Installation\InstallationStep;
use App\Enum\Installation\KeyEnv;
use App\Service\Admin\CommandService;
use App\Service\Api\AppApiService;
use App\Service\Global\EnvFile;
use Doctrine\DBAL\Exception;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\Service\Attribute\Required;

class InstallationRunner extends AppApiService
{
    /**
     * En-tête portant le jeton de l'installation en cours
     * @var string
     */
    public const string TOKEN_HEADER = 'X-Installation-Token';

    private InstallationLock $lock;

    private InstallationRequirements $requirements;

    private InstallationDataService $dataService;

    private InstallationDemoService $demoService;

    private DatabaseInspector $inspector;

    private CommandService $commandService;

    private EnvFile $envFile;

    private RateLimiterFactoryInterface $databaseLimiter;

    /**
     * @param InstallationLock $lock
     * @param InstallationRequirements $requirements
     * @param InstallationDataService $dataService
     * @param InstallationDemoService $demoService
     * @param DatabaseInspector $inspector
     * @param CommandService $commandService
     * @param EnvFile $envFile
     * @param RateLimiterFactoryInterface $databaseLimiter
     * @return void
     */
    #[Required]
    public function setRunnerServices(
        InstallationLock $lock,
        InstallationRequirements $requirements,
        InstallationDataService $dataService,
        InstallationDemoService $demoService,
        DatabaseInspector $inspector,
        CommandService $commandService,
        EnvFile $envFile,
        #[Autowire(service: 'limiter.installation_database')] RateLimiterFactoryInterface $databaseLimiter,
    ): void {
        $this->lock = $lock;
        $this->requirements = $requirements;
        $this->dataService = $dataService;
        $this->demoService = $demoService;
        $this->inspector = $inspector;
        $this->commandService = $commandService;
        $this->envFile = $envFile;
        $this->databaseLimiter = $databaseLimiter;
    }

    /**
     * Avancement de l'installation pour le jeton de la requête
     * @return InstallationState
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getState(): InstallationState
    {
        if ($this->lock->exists()) {
            return $this->lock->accepts($this->getToken()) ? InstallationState::RESUMABLE : InstallationState::STARTED;
        }
        return $this->hasFounder() ? InstallationState::UNDECLARED : InstallationState::NEW;
    }

    /**
     * Teste les accès à la base
     * @param InstallationDatabaseInput $database
     * @return DatabaseInspection
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function checkDatabase(InstallationDatabaseInput $database): DatabaseInspection
    {
        $this->checkAccess();
        $this->consumeDatabaseLimit();

        $inspection = $this->inspector->inspect($database);
        if (
            $inspection->status === DatabaseStatus::NOT_EMPTY &&
            $this->lock->usesDatabase($this->identify($database))
        ) {
            return new DatabaseInspection(DatabaseStatus::RESUMABLE, $inspection->label, $inspection->serverVersion);
        }
        return $inspection;
    }

    /**
     * Écrit .env.local et crée la base si elle n'existe pas
     * @param InstallationDatabaseInput $database
     * @return string jeton à présenter aux étapes suivantes
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function configure(InstallationDatabaseInput $database): string
    {
        $inspection = $this->checkDatabase($database);
        $translator = $this->getTranslator();
        if (!$inspection->status->isUsable()) {
            throw new ConflictException($inspection->status->message($database->name)->trans($translator));
        }
        if (!$this->requirements->areMet()) {
            throw new ConflictException($translator->trans('installation.error.requirements', domain: 'installation'));
        }

        $resumed = $this->lock->exists();
        $token = $resumed ? $this->getToken() : $this->lock->create();
        if ($token === null) {
            throw new ConflictException(
                $translator->trans('installation.error.already_started', domain: 'installation'),
            );
        }

        try {
            $this->execute(InstallationStep::CONFIGURATION, fn() => $this->writeConfiguration($database, $inspection));
        } catch (HttpException $exception) {
            // Jeton jamais reçu par le navigateur : le fichier bloquerait le prochain essai
            if (!$resumed) {
                $this->lock->delete();
            }
            throw $exception;
        }
        return $token;
    }

    /**
     * @param InstallationDatabaseInput $database
     * @param DatabaseInspection $inspection
     * @return void
     * @throws Exception
     */
    private function writeConfiguration(InstallationDatabaseInput $database, DatabaseInspection $inspection): void
    {
        if ($inspection->status === DatabaseStatus::TO_CREATE) {
            $this->inspector->create($database);
        }
        $this->envFile->write([
            KeyEnv::APP_ENV->value => Env::PROD->value,
            KeyEnv::APP_SECRET->value => bin2hex(random_bytes(16)),
            KeyEnv::NATHEO_DBNAME->value => $database->name,
            KeyEnv::DATABASE_URL->value => $this->inspector->buildUrl($database, (string) $inspection->serverVersion),
            KeyEnv::NATHEO_INSTALLED->value => '0',
        ]);
        $this->lock->configure(
            $this->identify($database),
            in_array($inspection->status, [DatabaseStatus::TO_CREATE, DatabaseStatus::EMPTY], true),
        );
    }

    /**
     * Crée les tables
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function createSchema(): void
    {
        $this->runStep(InstallationStep::SCHEMA, fn() => $this->commandService->createSchema());
    }

    /**
     * Enregistre les emails, les tokens, les options du site et le compte fondateur
     * @param InstallationDataInput $data
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function createData(InstallationDataInput $data): void
    {
        $this->runStep(InstallationStep::DATA, function () use ($data): void {
            $this->dataService->createMails();
            $this->dataService->createApiTokens();
            $this->dataService->saveSiteOptions($data->site->name, $data->site->locale, $data->site->address);
            $this->dataService->createFounder($data->account->login, $data->account->email, $data->account->password);
        });
    }

    /**
     * Ajoute le contenu de démonstration, une seule fois
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function createDemo(): void
    {
        $this->runStep(InstallationStep::DEMO, function (): void {
            if (!$this->lock->isDone(InstallationStep::DEMO)) {
                $this->demoService->load();
            }
        });
    }

    /**
     * Déclare le site installé
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function finish(): void
    {
        $this->runStep(
            InstallationStep::FINISH,
            fn() => $this->envFile->write([KeyEnv::NATHEO_INSTALLED->value => '1']),
        );
        $this->lock->delete();
    }

    /**
     * Exécute une étape quand le jeton est bon et les étapes précédentes terminées
     * @param InstallationStep $step
     * @param callable(): void $run
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function runStep(InstallationStep $step, callable $run): void
    {
        $translator = $this->getTranslator();
        if (!$this->lock->accepts($this->getToken())) {
            throw new ForbiddenException(
                $translator->trans('installation.error.already_started', domain: 'installation'),
            );
        }
        if (!array_all($step->requires(), fn(InstallationStep $required) => $this->lock->isDone($required))) {
            throw new ConflictException($translator->trans('installation.error.step_order', domain: 'installation'));
        }
        $this->execute($step, function () use ($step, $run): void {
            $run();
            $this->lock->complete($step);
        });
    }

    /**
     * Exécute le travail d'une étape, sa cause d'échec va dans les logs et la réponse porte un message traduit
     * @param InstallationStep $step
     * @param callable(): void $run
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function execute(InstallationStep $step, callable $run): void
    {
        set_time_limit(0);
        ignore_user_abort(true);
        $translator = $this->getTranslator();
        try {
            $free = $this->lock->exclusively($run);
        } catch (HttpException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            $this->getLogger()->error(
                sprintf('Installation, étape « %s » : %s', $step->getSlug(), $exception->getMessage()),
                ['exception' => $exception],
            );
            if ($this->isPermissionDenied($exception)) {
                throw new ConflictException(
                    $translator->trans('installation.error.database_rights', domain: 'installation'),
                );
            }
            throw new InternalServerErrorException(
                $translator->trans('installation.error.step_failed', domain: 'installation'),
            );
        }
        if (!$free) {
            throw new ConflictException($translator->trans('installation.error.step_running', domain: 'installation'));
        }
    }

    /**
     * Refuse une installation commencée ailleurs ou un site déjà installé
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function checkAccess(): void
    {
        $message = match ($this->getState()) {
            InstallationState::STARTED => $this->getTranslator()->trans(
                'installation.error.already_started',
                domain: 'installation',
            ),
            InstallationState::UNDECLARED => $this->getTranslator()->trans(
                'installation.error.already_installed',
                domain: 'installation',
            ),
            default => null,
        };
        if ($message !== null) {
            throw new ForbiddenException($message);
        }
    }

    /**
     * Compte une connexion à une base pour l'IP de la requête
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function consumeDatabaseLimit(): void
    {
        $clientIp = (string) $this->getRequestStack()->getCurrentRequest()?->getClientIp();
        $limit = $this->databaseLimiter->create($clientIp)->consume();
        if (!$limit->isAccepted()) {
            throw TooManyRequestsException::create(
                TooManyRequestsException::secondsBefore($limit),
                $this->getTranslator(),
            );
        }
    }

    /**
     * Droit refusé par la base : erreurs 1044, 1142 et 1227 de MySQL, 42501 de PostgreSQL
     * @param \Throwable $exception
     * @return bool
     */
    private function isPermissionDenied(\Throwable $exception): bool
    {
        for ($cause = $exception; $cause !== null; $cause = $cause->getPrevious()) {
            if (preg_match('/\b(1044|1142|1227) |SQLSTATE\[42501]/', $cause->getMessage()) === 1) {
                return true;
            }
        }
        return false;
    }

    /**
     * Indique si la base configurée contient un compte fondateur
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function hasFounder(): bool
    {
        try {
            return $this->getRepository(User::class)->count(['founder' => true]) > 0;
        } catch (Exception) {
            // Base absente ou sans table
            return false;
        }
    }

    /**
     * Identifiant d'une base pour reconnaître celle de l'installation en cours
     * @param InstallationDatabaseInput $database
     * @return string
     */
    private function identify(InstallationDatabaseInput $database): string
    {
        return hash(
            'sha256',
            implode('|', [$database->server, mb_strtolower($database->host), $database->port, $database->name]),
        );
    }

    /**
     * @return string|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getToken(): ?string
    {
        return $this->getRequestStack()->getCurrentRequest()?->headers->get(self::TOKEN_HEADER);
    }
}
