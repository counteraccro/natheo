<?php

declare(strict_types=1);
/**
 * Validation d'une nouvelle sauvegarde : nom valide et libre, tables présentes dans la base
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Validator\Admin\Tools\Database;

use App\Api\V2\Input\Admin\Tools\Database\CreateDatabaseBackupInput;
use App\Api\V2\Validator\AbstractTranslatedInputValidator;
use App\Enum\Admin\Tools\DatabaseManager\DatabaseManagerData;
use App\Service\Api\Admin\Tools\Database\ApiAdminDatabaseService;
use Doctrine\DBAL\Exception;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class ValidDatabaseBackupInputValidator extends AbstractTranslatedInputValidator
{
    public function __construct(private readonly ApiAdminDatabaseService $databaseService) {}

    /**
     * @param mixed $value
     * @param Constraint $constraint
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws Exception
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!($constraint instanceof ValidDatabaseBackupInput)) {
            throw new UnexpectedTypeException($constraint, ValidDatabaseBackupInput::class);
        }
        if (!($value instanceof CreateDatabaseBackupInput)) {
            return;
        }

        $name = trim((string) $value->name);
        if ($name !== '' && !DatabaseManagerData::isValidName($name)) {
            $this->addViolation(
                new TranslatableMessage('database_manager.validation.backup_name', [], 'database_manager'),
                'name',
            );
        } elseif (
            $name !== '' &&
            $this->databaseService->findBackup($name . DatabaseManagerData::FILE_DUMP_EXTENSION->value) !== null
        ) {
            $this->addViolation(
                new TranslatableMessage(
                    'database_manager.validation.backup_name_taken',
                    ['name' => $name],
                    'database_manager',
                ),
                'name',
            );
        }

        $tables = $this->databaseService->getTableNames();
        foreach ($value->tables as $index => $table) {
            if (is_string($table) && !in_array($table, $tables, true)) {
                $this->addViolation(
                    new TranslatableMessage(
                        'database_manager.validation.table_unknown',
                        ['table' => $table],
                        'database_manager',
                    ),
                    'tables[' . $index . ']',
                );
            }
        }
    }
}
