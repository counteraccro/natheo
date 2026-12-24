<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lance les tâches en attente après la réponse, ou demande au navigateur de le faire
 */

namespace App\EventListener;

use App\Service\Global\BackgroundTask\ResponseCloser;
use App\Service\Global\BackgroundTask\VisitTasks;
use App\Service\Global\WorkerStatus;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Messenger\Event\SendMessageToTransportsEvent;

final class VisitTasksListener
{
    /**
     * En-tête d'une réponse de l'API quand le navigateur doit appeler POST /background_task_runs
     */
    public const string HEADER = 'X-Background-Tasks';

    /**
     * Vrai quand la requête en cours a mis une tâche en file
     */
    private bool $sent = false;

    public function __construct(
        private readonly VisitTasks $visitTasks,
        private readonly ResponseCloser $responseCloser,
        #[Autowire('%app.api_v2.prefix%')] private readonly string $apiPrefix,
    ) {}

    /**
     * @param SendMessageToTransportsEvent $event
     * @return void
     */
    #[AsEventListener]
    public function onSent(SendMessageToTransportsEvent $event): void
    {
        $this->sent = $this->sent || array_key_exists(WorkerStatus::TRANSPORT, $event->getSenders());
    }

    /**
     * @param ResponseEvent $event
     * @return void
     */
    #[AsEventListener(event: KernelEvents::RESPONSE)]
    public function onResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest() || !$this->visitTasks->isEnabled() || $this->responseCloser->canClose()) {
            return;
        }
        if ($this->sent) {
            $this->visitTasks->expedite();
            $this->sent = false;
        }
        if (
            str_starts_with($event->getRequest()->getPathInfo(), $this->apiPrefix . '/') &&
            $this->visitTasks->isDue()
        ) {
            $event->getResponse()->headers->set(self::HEADER, '1');
        }
    }

    /**
     * Après l'enregistrement du profiler (-1024)
     * @param TerminateEvent $event
     * @return void
     */
    #[AsEventListener(event: KernelEvents::TERMINATE, priority: -2048)]
    public function onTerminate(TerminateEvent $event): void
    {
        $sent = $this->sent;
        $this->sent = false;
        if ($this->responseCloser->canClose() && ($sent || $this->visitTasks->isDue())) {
            $this->responseCloser->close();
            $this->visitTasks->run($sent);
        }
    }
}
