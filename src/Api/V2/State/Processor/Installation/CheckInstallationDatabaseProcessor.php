<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Traite POST /installation/database_check
 */

namespace App\Api\V2\State\Processor\Installation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Api\V2\Input\Installation\InstallationDatabaseInput;
use App\Api\V2\Output\Installation\InstallationDatabase;
use App\Service\Api\Installation\InstallationRunner;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProcessorInterface<InstallationDatabaseInput, InstallationDatabase>
 */
final readonly class CheckInstallationDatabaseProcessor implements ProcessorInterface
{
    public function __construct(private InstallationRunner $runner, private TranslatorInterface $translator) {}

    /**
     * @param InstallationDatabaseInput $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return InstallationDatabase
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): InstallationDatabase {
        $inspection = $this->runner->checkDatabase($data);
        return new InstallationDatabase(
            $inspection->status->isUsable(),
            $inspection->status->getSlug(),
            $inspection->label,
            $inspection->status->message($data->name)->trans($this->translator),
        );
    }
}
