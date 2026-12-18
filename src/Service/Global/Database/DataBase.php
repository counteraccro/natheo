<?php

declare(strict_types=1);
/**
 * Class Qui permet d'obtenir des informations sur la base de donnée
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Service\Global\Database;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Name\UnqualifiedName;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class DataBase
{
    /**
     * @var EntityManagerInterface
     */
    protected EntityManagerInterface $entityManager;

    /**
     * @var Connection|mixed
     */
    protected Connection $connection;

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function __construct(
        #[
            AutowireLocator([
                'entityManager' => EntityManagerInterface::class,
                'connexion' => Connection::class,
                'parameterBag' => ParameterBagInterface::class,
                'rawQueryManager' => RawQueryManager::class,
                'rawResultQueryManager' => RawResultQueryManager::class,
            ]),
        ]
        private readonly ContainerInterface $handlers,
    ) {
        $this->entityManager = $this->handlers->get('entityManager');
        $this->connection = $this->handlers->get('connexion');
    }

    /**
     * Vérifie si la table existe
     * @param string|null $tableName nom de la table sans préfix
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function isTableExiste(?string $tableName = null): bool
    {
        /** @var ParameterBagInterface $parameterBag */
        $parameterBag = $this->handlers->get('parameterBag');
        $prefix = $parameterBag->get('app.default_database_prefix');
        $schema = $this->getSchemaName();

        if ($tableName === null) {
            if ($prefix !== '') {
                $prefix .= '_';
            }
            $tableName = $prefix . 'user';
        }

        /** @var RawQueryManager $rawQueryManager */
        $rawQueryManager = $this->handlers->get('rawQueryManager');
        $params = ['table' => $tableName];
        if ($schema !== '') {
            $params['schema'] = $schema;
        }
        $query = $rawQueryManager->getQueryExistTable($schema !== '');

        $result = $this->executeRawQuery($query, $params);

        /** @var RawResultQueryManager $rawResultQueryManager */
        $rawResultQueryManager = $this->handlers->get('rawResultQueryManager');

        return $rawResultQueryManager->getResultExistTable($result);
    }

    /**
     * Retourne le schéma des tables : la base de données pour MySQL, le schéma courant (ex. public) pour PostgreSQL
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getSchemaName(): string
    {
        if ($this->connection->getDatabasePlatform() instanceof PostgreSQLPlatform) {
            return (string) $this->connection->fetchOne('SELECT current_schema()');
        }

        /** @var ParameterBagInterface $parameterBag */
        $parameterBag = $this->handlers->get('parameterBag');
        return str_replace('.', '', (string) $parameterBag->get('app.default_database_name'));
    }

    /**
     * test si le schema existe
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function isSchemaExist(): bool
    {
        /** @var ParameterBagInterface $parameterBag */
        $parameterBag = $this->handlers->get('parameterBag');
        $schema = $parameterBag->get('app.default_database_name');

        if (empty($schema)) {
            return true;
        }

        if (str_contains($schema, '.')) {
            $schema = str_replace('.', '', $schema);
        }

        try {
            $schemaManager = $this->connection->createSchemaManager();

            $databaseNames = array_map(
                static fn(UnqualifiedName $name): string => $name->getIdentifier()->getValue(),
                $schemaManager->introspectDatabaseNames(),
            );

            if ($schema !== '' && !in_array($schema, $databaseNames, true)) {
                return false;
            }
        } catch (Exception) {
            return false;
        }
        return true;
    }

    /**
     * Merge les champs d'associations dans le tableau de champs
     * @param array $tables
     * @return array
     */
    private function mergeAssociationColumnsInColumns(array $tables): array
    {
        foreach ($tables as &$table) {
            foreach ($table['assocationMapping'] as $associationMapping) {
                if (isset($associationMapping['joinColumnFieldNames'])) {
                    $i = 1;
                    foreach ($associationMapping['joinColumnFieldNames'] as $field) {
                        array_splice($table['columns'], $i, 0, $field);
                        $i++;
                    }
                }
                unset($table['assocationMapping']);
            }
        }
        return $tables;
    }

    /**
     * Convertie les noms des champs en snake_case
     * @param array $tables
     * @return array
     */
    private function convertFieldCamelCaseToSnakeCase(array $tables): array
    {
        foreach ($tables as &$table) {
            foreach ($table['columns'] as $key => $column) {
                $table['columns'][$key] = self::convertCamelCaseToSnakeCase($column);
            }
        }
        return $tables;
    }

    /**
     * Exécute une requête SQL brute
     * @param string $query
     * @param array $params paramètres nommés de la requête
     * @return array
     */
    public function executeRawQuery(string $query, array $params = []): array
    {
        try {
            $statement = $this->entityManager->getConnection()->prepare($query);
        } catch (Exception $e) {
            return [
                'result' => [],
                'header' => [],
                'error' => $e->getMessage(),
            ];
        }

        try {
            foreach ($params as $key => $value) {
                $statement->bindValue($key, $value);
            }
            $result = $statement->executeQuery()->fetchAllAssociative();
        } catch (Exception $e) {
            return [
                'result' => [],
                'header' => [],
                'error' => $e->getMessage(),
            ];
        }

        $header = [];
        if (!empty($result)) {
            $header = array_keys($result[0]);
        }

        return [
            'result' => $result,
            'header' => $header,
            'error' => '',
        ];
    }

    /**
     * Convertit un nom camelCase en snake_case
     * @param string $camelCase
     * @return string
     */
    private static function convertCamelCaseToSnakeCase(string $camelCase): string
    {
        $result = '';
        for ($i = 0; $i < strlen($camelCase); $i++) {
            $char = $camelCase[$i];
            $result .= ctype_upper($char) ? '_' . strtolower($char) : $char;
        }
        return ltrim($result, '_');
    }
}
