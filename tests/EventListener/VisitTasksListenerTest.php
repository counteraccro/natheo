<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Déclenchement des tâches en arrière-plan selon le serveur
 */

namespace App\Tests\EventListener;

use App\EventListener\VisitTasksListener;
use App\Service\Global\BackgroundTask\ResponseCloser;
use App\Service\Global\BackgroundTask\VisitTasks;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\SendMessageToTransportsEvent;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

class VisitTasksListenerTest extends TestCase
{
    /**
     * Réponse fermée avant le traitement, immédiat quand la requête a créé une tâche
     * @return void
     */
    public function testAfterResponse(): void
    {
        $visitTasks = $this->createMock(VisitTasks::class);
        $visitTasks->method('isEnabled')->willReturn(true);
        $visitTasks->method('isDue')->willReturn(false);
        $visitTasks->expects($this->once())->method('run')->with(true);
        $closer = $this->createMock(ResponseCloser::class);
        $closer->method('canClose')->willReturn(true);
        $closer->expects($this->once())->method('close');
        $listener = new VisitTasksListener($visitTasks, $closer, '/api/v2');

        $this->assertNull($this->respond($listener, '/api/v2/pages'));
        $this->terminate($listener);

        $listener->onSent($this->createSentEvent('async'));
        $this->terminate($listener);
        $this->terminate($listener);
    }

    /**
     * Serveur qui garde la requête ouverte : rien après la réponse, en-tête sur les seules réponses de l'API
     * @return void
     */
    public function testAskTheBrowser(): void
    {
        $visitTasks = $this->createMock(VisitTasks::class);
        $visitTasks->method('isEnabled')->willReturn(true);
        $visitTasks->method('isDue')->willReturn(true);
        $visitTasks->expects($this->never())->method('run');
        $visitTasks->expects($this->once())->method('expedite');
        $closer = $this->createStub(ResponseCloser::class);
        $closer->method('canClose')->willReturn(false);
        $listener = new VisitTasksListener($visitTasks, $closer, '/api/v2');

        $listener->onSent($this->createSentEvent('failed'));
        $this->assertNull($this->respond($listener, '/fr/page/accueil'));
        $listener->onSent($this->createSentEvent('async'));
        $this->assertSame('1', $this->respond($listener, '/api/v2/pages'));
        $this->terminate($listener);
    }

    /**
     * Mécanisme coupé : aucun en-tête
     * @return void
     */
    public function testDisabled(): void
    {
        $visitTasks = $this->createStub(VisitTasks::class);
        $visitTasks->method('isEnabled')->willReturn(false);
        $closer = $this->createStub(ResponseCloser::class);
        $listener = new VisitTasksListener($visitTasks, $closer, '/api/v2');
        $this->assertNull($this->respond($listener, '/api/v2/pages'));
    }

    /**
     * @param VisitTasksListener $listener
     * @param string $path
     * @return string|null valeur de l'en-tête
     */
    private function respond(VisitTasksListener $listener, string $path): ?string
    {
        $response = new Response();
        $listener->onResponse(
            new ResponseEvent(
                $this->createStub(HttpKernelInterface::class),
                Request::create($path),
                HttpKernelInterface::MAIN_REQUEST,
                $response,
            ),
        );
        return $response->headers->get(VisitTasksListener::HEADER);
    }

    /**
     * @param VisitTasksListener $listener
     * @return void
     */
    private function terminate(VisitTasksListener $listener): void
    {
        $listener->onTerminate(
            new TerminateEvent($this->createStub(HttpKernelInterface::class), new Request(), new Response()),
        );
    }

    /**
     * @param string $transport
     * @return SendMessageToTransportsEvent
     */
    private function createSentEvent(string $transport): SendMessageToTransportsEvent
    {
        return new SendMessageToTransportsEvent(new Envelope(new \stdClass()), [$transport => new InMemoryTransport()]);
    }
}
