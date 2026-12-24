<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test RawResultQueryManager
 */
namespace App\Tests\Service\Global\Database;

use App\Tests\AppWebTestCase;
use App\Service\Global\Database\DataBase;
use App\Service\Global\Database\RawQueryManager;
use App\Service\Global\Database\RawResultQueryManager;
use Symfony\Contracts\Translation\TranslatorInterface;

class RawResultQueryManagerTest extends AppWebTestCase
{
    /**
     * @var DataBase
     */
    private Database $database;

    /**
     * @var RawQueryManager
     */
    private RawQueryManager $rawQueryManager;

    /**
     * @var RawResultQueryManager
     */
    private RawResultQueryManager $rawResultQueryManager;

    private TranslatorInterface $translate;

    public function setUp(): void
    {
        parent::setUp();
        $this->database = $this->container->get(Database::class);
        $this->rawQueryManager = new RawQueryManager();
        $this->rawResultQueryManager = new RawResultQueryManager();
        $this->translate = $this->container->get(TranslatorInterface::class);
    }

    /**
     * test méthode getResultExistTable()
     * @return void
     */
    public function testGetResultExistTable(): void
    {
        $sql = $this->rawQueryManager->getQueryExistTable();
        $result = $this->database->executeRawQuery($sql, [
            'schema' => $this->database->getSchemaName(),
            'table' => 'user',
        ]);
        $result = $this->rawResultQueryManager->getResultExistTable($result);
        $this->assertTrue($result);

        $sql = $this->rawQueryManager->getQueryExistTable();
        $result = $this->database->executeRawQuery($sql, [
            'schema' => $this->database->getSchemaName(),
            'table' => 'test-unit',
        ]);
        $result = $this->rawResultQueryManager->getResultExistTable($result);
        $this->assertFalse($result);
    }
}
