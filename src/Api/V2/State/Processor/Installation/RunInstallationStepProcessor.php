<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Traite les étapes de l'installation (POST /installation/steps/…)
 */

namespace App\Api\V2\State\Processor\Installation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Api\V2\Input\Installation\InstallationDatabaseInput;
use App\Api\V2\Input\Installation\InstallationDataInput;
use App\Api\V2\Output\Installation\InstallationStepResult;
use App\Api\V2\Resource\Installation\Installation;
use App\Enum\Installation\InstallationStep;
use App\Service\Api\Installation\InstallationRunner;
use App\Service\Api\Installation\InstallationWorkerToken;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * @implements ProcessorInterface<InstallationDatabaseInput|InstallationDataInput|null, InstallationStepResult>
 */
final readonly class RunInstallationStepProcessor implements ProcessorInterface
{
    public function __construct(private InstallationRunner $runner, private InstallationWorkerToken $workerToken) {}

    /**
     * @param InstallationDatabaseInput|InstallationDataInput|null $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return InstallationStepResult
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): InstallationStepResult {
        /** @var InstallationStep $step */
        $step = $operation->getExtraProperties()[Installation::STEP];
        $token = null;
        match ($step) {
            InstallationStep::CONFIGURATION => ($token = $this->runner->configure($data)),
            InstallationStep::SCHEMA => $this->runner->createSchema(),
            InstallationStep::DATA => $this->runner->createData($data),
            InstallationStep::DEMO => $this->runner->createDemo(),
            InstallationStep::FINISH => $this->runner->finish(),
        };
        if ($step === InstallationStep::FINISH) {
            $token = $this->workerToken->create();
        }
        return new InstallationStepResult($step->getSlug(), $token);
    }
}
