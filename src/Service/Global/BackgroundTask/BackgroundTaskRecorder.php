<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écrit l'historique des tâches en arrière-plan ; une erreur d'écriture est journalisée et n'arrête pas la tâche
 */

namespace App\Service\Global\BackgroundTask;

use App\Enum\Admin\System\BackgroundTask\BackgroundTaskError;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskSource;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskStatus;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskType;
use App\Repository\Admin\System\BackgroundTaskRepository;
use Doctrine\DBAL\Exception;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

class BackgroundTaskRecorder
{
    /**
     * Longueur gardée du message d'une erreur
     */
    private const int ERROR_LENGTH = 1000;

    /**
     * Adresse email citée dans une erreur, celle d'un refus SMTP par exemple
     */
    private const string EMAIL_PATTERN = '/(?:[^\s<>"\'(),:;@\[\]]|(?<=\w)\'(?=\w))+@[^\s<>"\'(),:;@\[\]]+/u';

    private BackgroundTaskSource $source = BackgroundTaskSource::COMMAND;

    /**
     * Tâche en cours de traitement
     */
    private ?int $current = null;

    public function __construct(
        private readonly BackgroundTaskRepository $repository,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * Exécute une fonction dont les tâches sont attribuées à une source
     * @template T
     * @param BackgroundTaskSource $source
     * @param callable(): T $callback
     * @return T
     */
    public function runAs(BackgroundTaskSource $source, callable $callback): mixed
    {
        $previous = $this->source;
        $this->source = $source;
        try {
            return $callback();
        } finally {
            $this->source = $previous;
        }
    }

    /**
     * @param BackgroundTaskType $type
     * @param string|null $label
     * @return int|null identifiant de la tâche, null si elle n'a pas pu être enregistrée
     */
    public function create(BackgroundTaskType $type, ?string $label = null): ?int
    {
        $id = null;
        $this->write(function () use ($type, $label, &$id): void {
            $id = $this->repository->insert($type, $label, $this->clock->now());
        });
        return $id;
    }

    /**
     * @param int|null $id
     * @return void
     */
    public function start(?int $id): void
    {
        $this->current = $id;
        if ($id !== null) {
            $this->write(fn() => $this->repository->start($id, $this->source->value, $this->clock->now()));
        }
    }

    /**
     * Remplace le libellé de la tâche en cours, sans effet hors d'une tâche
     * @param string $label
     * @return void
     */
    public function relabel(string $label): void
    {
        $id = $this->current;
        if ($id !== null) {
            $this->write(fn() => $this->repository->relabel($id, $label));
        }
    }

    /**
     * @param int|null $id
     * @return string|null null pour une tâche absente de l'historique ou sans libellé
     */
    public function getLabel(?int $id): ?string
    {
        $label = null;
        if ($id !== null) {
            $this->write(function () use ($id, &$label): void {
                $label = $this->repository->findLabel($id);
            });
        }
        return $label;
    }

    /**
     * @param int|null $id
     * @return void
     */
    public function succeed(?int $id): void
    {
        $this->current = null;
        if ($id !== null) {
            $this->write(
                fn() => $this->repository->finish($id, BackgroundTaskStatus::SUCCESS, null, $this->clock->now()),
            );
        }
    }

    /**
     * @param int|null $id
     * @param BackgroundTaskError|string $error erreur connue ou message, dont les adresses email sont masquées
     * @param bool $willRetry
     * @return void
     */
    public function fail(?int $id, BackgroundTaskError|string $error, bool $willRetry = false): void
    {
        $this->current = null;
        if ($id === null) {
            return;
        }
        $status = $willRetry ? BackgroundTaskStatus::RETRYING : BackgroundTaskStatus::FAILED;
        $error =
            $error instanceof BackgroundTaskError
                ? $error->value
                : mb_substr(
                    (string) preg_replace(self::EMAIL_PATTERN, '***@***', mb_scrub($error)),
                    0,
                    self::ERROR_LENGTH,
                );
        $this->write(fn() => $this->repository->finish($id, $status, $error, $this->clock->now()));
    }

    /**
     * @param callable(): void $callback
     * @return void
     */
    private function write(callable $callback): void
    {
        try {
            $callback();
        } catch (Exception $exception) {
            $this->logger->error('Historique des tâches indisponible : ' . $exception->getMessage());
        }
    }
}
