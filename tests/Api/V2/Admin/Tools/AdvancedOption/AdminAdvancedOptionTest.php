<?php

declare(strict_types=1);
/**
 * Tests des options avancées, actions remplacées par un double
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Tests\Api\V2\Admin\Tools\AdvancedOption;

use App\Api\V2\Resource\Admin\Tools\AdvancedOption\AdminAdvancedOptionAction;
use App\Api\V2\Resource\Admin\Tools\AdvancedOption\AdminAdvancedOptions;
use App\Entity\Admin\System\ActionLog;
use App\Enum\Admin\Tools\AdvancedOption\AdvancedOptionAction;
use App\Service\Api\Admin\Tools\AdvancedOption\AdvancedOptionRunner;
use App\Tests\Api\V2\AppApiV2TestCase;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Response;

class AdminAdvancedOptionTest extends AppApiV2TestCase
{
    /**
     * Actions lancées
     * @var string[]
     */
    private array $commands = [];

    private ?AdvancedOptionRunner $runner = null;

    /**
     * État lu ; module réservé au super administrateur
     * @return void
     */
    public function testGet(): void
    {
        $this->useDoubles(true);
        $response = $this->requestV2('GET', '/admin/advanced_options', headers: $this->superAdminHeaders());
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminAdvancedOptions::class);
        $content = $this->decode($response);
        $this->assertTrue($content['environmentEditable']);
        $this->assertSame($this->databaseName(), $content['databaseName']);
        $debug = static::getContainer()->getParameter('kernel.debug');
        $this->assertSame([$debug, $debug], [$content['resetDataAllowed'], $content['resetDatabaseAllowed']]);

        $admin = $this->adminSessionHeaders($this->createUserAdmin(['disabled' => false, 'anonymous' => false]));
        $this->assertProblem($this->requestV2('GET', '/admin/advanced_options', headers: $admin), 403);
    }

    /**
     * Changement d'environnement : bascule et cache vidé, journalisé ; 409 quand APP_ENV n'est pas modifiable
     * @return void
     */
    public function testSwitchEnvironment(): void
    {
        $this->useDoubles(true);
        $headers = $this->superAdminHeaders();
        $response = $this->action(['action' => 'switch_environment'], $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminAdvancedOptionAction::class);
        $this->assertSame(
            ['action' => 'switch_environment', 'redirect' => null],
            array_intersect_key($this->decode($response), ['action' => 0, 'redirect' => 0]),
        );
        $this->assertSame(['switch_environment'], $this->commands);
        $log = $this->em->getRepository(ActionLog::class)->findOneBy(['module' => 'advanced_option']);
        $this->assertSame(['update', 'switch_environment'], [$log?->getAction(), $log?->getLabel()]);

        $this->useDoubles(false);
        $this->commands = [];
        $this->assertProblem($this->action(['action' => 'switch_environment'], $headers), 409);
        $this->assertSame([], $this->commands);
    }

    /**
     * Remises à zéro : nom de la base exigé (422), mode debug exigé (409), redirection après succès
     * @return void
     */
    public function testResets(): void
    {
        $this->useDoubles(true);
        $headers = $this->superAdminHeaders();
        $debug = static::getContainer()->getParameter('kernel.debug');

        foreach ([null, 'autre_base'] as $confirmation) {
            $response = $this->action(['action' => 'reset_data', 'confirmation' => $confirmation], $headers);
            if ($debug) {
                $content = $this->assertProblem($response, 422);
                $this->assertSame('confirmation', $content['violations'][0]['propertyPath']);
            } else {
                $this->assertProblem($response, 409);
            }
        }
        $this->assertSame([], $this->commands);

        $response = $this->action(['action' => 'reset_data', 'confirmation' => $this->databaseName()], $headers);
        if (!$debug) {
            $this->assertProblem($response, 409);
            return;
        }
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringEndsWith('/fr/admin/login', $this->decode($response)['redirect']);
        $this->assertSame(['reset_data'], $this->commands);

        $this->commands = [];
        $response = $this->action(['action' => 'reset_database', 'confirmation' => $this->databaseName()], $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNotNull($this->decode($response)['redirect']);
        $this->assertSame(['reset_database'], $this->commands);

        $this->commands = [];
        $this->runner->reopenable = false;
        $body = ['action' => 'reset_database', 'confirmation' => $this->databaseName()];
        $this->assertProblem($this->action($body, $headers), 409);
        $this->assertSame([], $this->commands);
    }

    /**
     * Données d'origine non rechargeables : reset_data refusée avant toute action, reset_database toujours permise
     * @return void
     */
    public function testResetDataRefused(): void
    {
        if (!static::getContainer()->getParameter('kernel.debug')) {
            $this->markTestSkipped('Les remises à zéro demandent le mode debug');
        }
        $this->useDoubles(true);
        $this->runner->loadable = false;
        $headers = $this->superAdminHeaders();

        $content = $this->decode($this->requestV2('GET', '/admin/advanced_options', headers: $headers));
        $this->assertSame([false, true], [$content['resetDataAllowed'], $content['resetDatabaseAllowed']]);

        $body = ['action' => 'reset_data', 'confirmation' => $this->databaseName()];
        $content = $this->assertProblem($this->action($body, $headers), 409);
        $this->assertStringContainsString('APP_ENV=dev', $content['detail']);
        $this->assertSame([], $this->commands);

        $body['action'] = 'reset_database';
        $this->assertEquals(200, $this->action($body, $headers)->getStatusCode());
        $this->assertSame(['reset_database'], $this->commands);
    }

    /**
     * Commande en échec : 500 au message générique ; action inconnue : 422
     * @return void
     */
    public function testErrors(): void
    {
        $this->useDoubles(true, true);
        $headers = $this->superAdminHeaders();
        $content = $this->assertProblem($this->action(['action' => 'switch_environment'], $headers), 500);
        $this->assertStringNotContainsString('secret', $content['detail']);
        $this->assertSame(
            $this->translator->trans('advanced_options.error.action_failed', domain: 'advanced_options'),
            $content['detail'],
        );

        $content = $this->assertProblem($this->action(['action' => 'drop_everything'], $headers), 422);
        $this->assertSame('action', $content['violations'][0]['propertyPath']);
    }

    /**
     * Remplace les actions par un double qui note leurs appels ; le double reste en place jusqu'à la fin du test
     * @param bool $editable
     * @param bool $failing les actions lèvent une exception
     * @return void
     */
    private function useDoubles(bool $editable, bool $failing = false): void
    {
        if ($this->runner !== null) {
            $this->runner->editable = $editable;
            $this->runner->failing = $failing;
            return;
        }
        $this->client->disableReboot();
        $this->runner = new class ($this->commands, $editable, $failing) extends AdvancedOptionRunner {
            public bool $reopenable = true;

            public bool $loadable = true;

            /**
             * @param string[] $commands
             * @param bool $editable
             * @param bool $failing
             */
            public function __construct(private array &$commands, public bool $editable, public bool $failing) {}

            public function isEnvironmentEditable(): bool
            {
                return $this->editable;
            }

            public function isInstallationReopenable(): bool
            {
                return $this->reopenable;
            }

            public function isFixturesLoadable(): bool
            {
                return $this->loadable;
            }

            public function run(AdvancedOptionAction $action): void
            {
                if ($this->failing) {
                    throw new \RuntimeException('Commande refusée : mot de passe secret');
                }
                $this->commands[] = $action->getSlug();
            }
        };
        static::getContainer()->set(AdvancedOptionRunner::class, $this->runner);
    }

    /**
     * @param array $body
     * @param array<string, string> $headers
     * @return Response
     */
    private function action(array $body, array $headers): Response
    {
        return $this->requestV2('POST', '/admin/advanced_option_actions', body: $body, headers: $headers);
    }

    /**
     * @return array<string, string>
     */
    private function superAdminHeaders(): array
    {
        return $this->adminSessionHeaders($this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]));
    }

    /**
     * @return string
     */
    private function databaseName(): string
    {
        return (string) static::getContainer()->get(Connection::class)->getDatabase();
    }
}
