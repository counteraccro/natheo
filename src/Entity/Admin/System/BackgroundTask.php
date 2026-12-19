<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tâche en arrière-plan, de sa demande à son résultat
 */

namespace App\Entity\Admin\System;

use App\Enum\Admin\System\BackgroundTask\BackgroundTaskSource;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskStatus;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskType;
use App\Enum\Installation\DoctrineStrategy;
use App\Repository\Admin\System\BackgroundTaskRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BackgroundTaskRepository::class)]
#[ORM\Table(name: 'background_task')]
#[ORM\Index(name: 'IDX_BACKGROUND_TASK_CREATED_AT', columns: ['created_at'])]
class BackgroundTask
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: DoctrineStrategy::CURRENT)]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, enumType: BackgroundTaskType::class)]
    private BackgroundTaskType $type;

    /**
     * Objet de l'email ou nom du fichier, null pour une purge
     */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $label = null;

    #[ORM\Column(length: 20, enumType: BackgroundTaskStatus::class)]
    private BackgroundTaskStatus $status;

    /**
     * Null tant que la tâche n'a pas commencé
     */
    #[ORM\Column(length: 20, nullable: true, enumType: BackgroundTaskSource::class)]
    private ?BackgroundTaskSource $source = null;

    #[ORM\Column]
    private int $attempts = 0;

    /**
     * Message de la dernière erreur ou valeur de BackgroundTaskError
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $error = null;

    /**
     * Date de la demande
     */
    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /**
     * Début du dernier essai
     */
    #[ORM\Column(name: 'started_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $startedAt = null;

    /**
     * Fin du dernier essai
     */
    #[ORM\Column(name: 'finished_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $finishedAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): BackgroundTaskType
    {
        return $this->type;
    }

    public function setType(BackgroundTaskType $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(?string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function getStatus(): BackgroundTaskStatus
    {
        return $this->status;
    }

    public function setStatus(BackgroundTaskStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getSource(): ?BackgroundTaskSource
    {
        return $this->source;
    }

    public function setSource(?BackgroundTaskSource $source): static
    {
        $this->source = $source;

        return $this;
    }

    public function getAttempts(): int
    {
        return $this->attempts;
    }

    public function setAttempts(int $attempts): static
    {
        $this->attempts = $attempts;

        return $this;
    }

    public function getError(): ?string
    {
        return $this->error;
    }

    public function setError(?string $error): static
    {
        $this->error = $error;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getStartedAt(): ?\DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function setStartedAt(?\DateTimeImmutable $startedAt): static
    {
        $this->startedAt = $startedAt;

        return $this;
    }

    public function getFinishedAt(): ?\DateTimeImmutable
    {
        return $this->finishedAt;
    }

    public function setFinishedAt(?\DateTimeImmutable $finishedAt): static
    {
        $this->finishedAt = $finishedAt;

        return $this;
    }
}
