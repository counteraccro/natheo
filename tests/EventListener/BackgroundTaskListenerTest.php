<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Historique des messages mis en file et de leurs échecs
 */

namespace App\Tests\EventListener;

use App\Entity\Admin\System\BackgroundTask;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskStatus;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskType;
use App\EventListener\BackgroundTaskListener;
use App\Messenger\BackgroundTaskStamp;
use App\Service\Global\WorkerStatus;
use App\Tests\AppWebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\SendMessageToTransportsEvent;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Mime\Email;

class BackgroundTaskListenerTest extends AppWebTestCase
{
    /**
     * Un email garde son objet, jamais son destinataire
     * @return void
     */
    public function testEmail(): void
    {
        $this->send($this->createEmail());

        $task = $this->getTask();
        $this->assertSame(
            [BackgroundTaskType::EMAIL, 'Bienvenue', BackgroundTaskStatus::WAITING],
            [$task->getType(), $task->getLabel(), $task->getStatus()],
        );
        $row = $this->em->getConnection()->fetchAssociative('SELECT * FROM background_task');
        $this->assertStringNotContainsString('destinataire', (string) json_encode($row));
    }

    /**
     * Un message de projet est de type autre, avec sa classe en libellé
     * @return void
     */
    public function testOther(): void
    {
        $this->send(new \stdClass());

        $task = $this->getTask();
        $this->assertSame([BackgroundTaskType::OTHER, \stdClass::class], [$task->getType(), $task->getLabel()]);
    }

    /**
     * Un message déjà suivi ou envoyé dans une autre file n'ajoute pas de tâche
     * @return void
     */
    public function testNotRecorded(): void
    {
        $this->send(new \stdClass(), 'failed');
        $envelope = $this->send(new \stdClass());
        $this->getListener()->onSent(new SendMessageToTransportsEvent($envelope, [WorkerStatus::TRANSPORT => null]));

        $this->assertCount(1, $this->em->getRepository(BackgroundTask::class)->findAll());
    }

    /**
     * Les adresses email citées par une erreur sont masquées
     * @param string $error
     * @param string $expected
     * @return void
     */
    #[DataProvider('getErrors')]
    public function testErrorAddresses(string $error, string $expected): void
    {
        $envelope = $this->send($this->createEmail());
        $this->getListener()->onFailed(
            new WorkerMessageFailedEvent($envelope, WorkerStatus::TRANSPORT, new \RuntimeException($error)),
        );

        $this->assertSame($expected, $this->getTask()->getError());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function getErrors(): array
    {
        return [
            'refus SMTP' => [
                'got code "550", with message "550 5.1.1 <destinataire@exemple.fr>: rejected"',
                'got code "550", with message "550 5.1.1 <***@***>: rejected"',
            ],
            'apostrophe' => ["Refus de o'brien+site@exemple.fr.", 'Refus de ***@***'],
            'compte MySQL' => [
                "Access denied for user 'natheo'@'localhost'",
                "Access denied for user 'natheo'@'localhost'",
            ],
            'sans adresse' => ['Connection timed out', 'Connection timed out'],
        ];
    }

    /**
     * @param object $message
     * @param string $transport
     * @return Envelope
     */
    private function send(object $message, string $transport = WorkerStatus::TRANSPORT): Envelope
    {
        $event = new SendMessageToTransportsEvent(new Envelope($message), [$transport => null]);
        $this->getListener()->onSent($event);
        $this->assertSame(
            $transport === WorkerStatus::TRANSPORT,
            $event->getEnvelope()->last(BackgroundTaskStamp::class) !== null,
        );
        return $event->getEnvelope();
    }

    /**
     * @return SendEmailMessage
     */
    private function createEmail(): SendEmailMessage
    {
        return new SendEmailMessage(
            (new Email())
                ->from('site@exemple.fr')
                ->to('destinataire@exemple.fr')
                ->subject('Bienvenue')
                ->text('Bonjour'),
        );
    }

    /**
     * @return BackgroundTaskListener
     */
    private function getListener(): BackgroundTaskListener
    {
        return self::getContainer()->get(BackgroundTaskListener::class);
    }

    /**
     * @return BackgroundTask
     */
    private function getTask(): BackgroundTask
    {
        $this->em->clear();
        $tasks = $this->em->getRepository(BackgroundTask::class)->findAll();
        $this->assertCount(1, $tasks);
        return $tasks[0];
    }
}
