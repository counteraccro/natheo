<?php

declare(strict_types=1);

namespace App\Entity\Admin\System;

use App\Enum\Installation\DoctrineStrategy;
use App\Repository\Admin\System\MailRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'mail')]
#[ORM\Entity(repositoryClass: MailRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Mail
{
    public const string DEFAULT_ALIAS = 'mail';

    public const array ALLOWED_ORDER_FIELDS = ['id', 'title', 'description', 'createdAt', 'updateAt'];

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: DoctrineStrategy::CURRENT)]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: '`key`', length: 255)]
    private ?string $key = null;

    #[ORM\Column(length: 255)]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $description = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $keyWords = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(name: 'update_at', type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $updateAt = null;

    #[ORM\OneToMany(mappedBy: 'mail', targetEntity: MailTranslation::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $mailTranslations;

    public function __construct()
    {
        $this->mailTranslations = new ArrayCollection();
    }

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updateAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updateAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getKeyWords(): ?string
    {
        return $this->keyWords;
    }

    public function setKeyWords(string $keyWords): self
    {
        $this->keyWords = $keyWords;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdateAt(): ?\DateTimeImmutable
    {
        return $this->updateAt;
    }

    public function setUpdateAt(\DateTimeImmutable $updateAt): self
    {
        $this->updateAt = $updateAt;

        return $this;
    }

    /**
     * @return Collection<int, MailTranslation>
     */
    public function getMailTranslations(): Collection
    {
        return $this->mailTranslations;
    }

    public function addMailTranslation(MailTranslation $mailTranslation): self
    {
        if (!$this->mailTranslations->contains($mailTranslation)) {
            $this->mailTranslations->add($mailTranslation);
            $mailTranslation->setMail($this);
        }

        return $this;
    }

    public function removeMailTranslation(MailTranslation $mailTranslation): self
    {
        if ($this->mailTranslations->removeElement($mailTranslation)) {
            // set the owning side to null (unless already changed)
            if ($mailTranslation->getMail() === $this) {
                $mailTranslation->setMail(null);
            }
        }

        return $this;
    }

    /**
     * Retourne la traduction en fonction de la locale
     * @param string $locale
     * @return MailTranslation|null null si aucune traduction n'existe pour cette locale
     */
    public function getMailTranslationByLocale(string $locale): ?MailTranslation
    {
        return $this->getMailTranslations()->findFirst(
            fn(int $key, MailTranslation $mailTranslation) => $mailTranslation->getLocale() === $locale,
        );
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function getKey(): ?string
    {
        return $this->key;
    }

    public function setKey(string $key): self
    {
        $this->key = $key;

        return $this;
    }
}
