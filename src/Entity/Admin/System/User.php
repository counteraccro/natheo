<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Entité User, compte pour accéder à l'administration
 */

namespace App\Entity\Admin\System;

use App\Entity\Admin\Content\Faq\Faq;
use App\Entity\Admin\Content\Media\Media;
use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Notification;
use App\Entity\Admin\Tools\SqlManager;
use App\Enum\Installation\DoctrineStrategy;
use App\Repository\Admin\System\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\EquatableInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

// Nom entre backticks : « user » est un mot réservé de PostgreSQL, Doctrine le cite pour chaque SGBD
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[UniqueEntity('email')]
#[ORM\Table(name: '`user`')]
#[ORM\HasLifecycleCallbacks]
class User implements UserInterface, PasswordAuthenticatedUserInterface, EquatableInterface
{
    public const string DEFAULT_ALIAS = 'user';

    public const array ALLOWED_ORDER_FIELDS = ['id', 'login', 'email', 'createdAt', 'updateAt', 'firstname'];

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: DoctrineStrategy::CURRENT)]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    private ?string $email = null;

    #[ORM\Column]
    private array $roles = [];

    /**
     * @var ?string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $login = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $firstname = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $lastname = null;

    #[ORM\Column]
    private ?bool $disabled = false;

    #[ORM\Column]
    private ?bool $anonymous = false;

    #[ORM\Column]
    private ?bool $founder = false;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(name: 'update_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $updateAt = null;

    #[ORM\OneToMany(targetEntity: OptionUser::class, mappedBy: 'user', cascade: ['persist'], orphanRemoval: true)]
    private Collection $optionsUser;

    #[ORM\OneToMany(targetEntity: Notification::class, mappedBy: 'user', cascade: ['persist'], orphanRemoval: true)]
    private Collection $notifications;

    #[ORM\OneToMany(targetEntity: UserData::class, mappedBy: 'user', cascade: ['persist'], orphanRemoval: true)]
    private Collection $userData;

    #[ORM\OneToMany(targetEntity: Media::class, mappedBy: 'user')]
    private Collection $medias;

    #[ORM\OneToMany(targetEntity: Page::class, mappedBy: 'user')]
    private Collection $pages;

    #[ORM\OneToMany(targetEntity: Faq::class, mappedBy: 'user')]
    private Collection $faqs;

    #[ORM\OneToMany(targetEntity: SqlManager::class, mappedBy: 'user')]
    private Collection $sqlManagers;

    /**
     * @var Collection<int, Menu>
     */
    #[ORM\OneToMany(targetEntity: Menu::class, mappedBy: 'user')]
    private Collection $menus;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $avatar = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    public function __construct()
    {
        $this->optionsUser = new ArrayCollection();
        $this->notifications = new ArrayCollection();
        $this->userData = new ArrayCollection();
        $this->medias = new ArrayCollection();
        $this->pages = new ArrayCollection();
        $this->faqs = new ArrayCollection();
        $this->sqlManagers = new ArrayCollection();
        $this->menus = new ArrayCollection();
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

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    public function setRoles(array $roles): self
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Appelé à chaque rafraîchissement de la session : si le user rechargé n'est plus équivalent,
     * la session est invalidée (compte désactivé ou anonymisé, mot de passe, email ou rôles modifiés)
     * @param UserInterface $user
     * @return bool
     */
    public function isEqualTo(UserInterface $user): bool
    {
        if (!($user instanceof self) || $user->isDisabled() || $user->isAnonymous()) {
            return false;
        }

        $roles = $this->getRoles();
        $refreshedRoles = $user->getRoles();
        sort($roles);
        sort($refreshedRoles);

        return $this->getUserIdentifier() === $user->getUserIdentifier() &&
            $this->getPassword() === $user->getPassword() &&
            $roles === $refreshedRoles;
    }

    /**
     *
     * @return void
     */
    #[\Deprecated]
    public function eraseCredentials(): void
    {
        // If you store any temporary, sensitive data on the user, clear it here
        // $this->plainPassword = null;
    }

    public function getLogin(): ?string
    {
        return $this->login;
    }

    public function setLogin(?string $login): self
    {
        $this->login = $login;

        return $this;
    }

    public function getFirstname(): ?string
    {
        return $this->firstname;
    }

    public function setFirstname(?string $firstname): self
    {
        $this->firstname = $firstname;

        return $this;
    }

    public function getLastname(): ?string
    {
        return $this->lastname;
    }

    public function setLastname(?string $lastname): self
    {
        $this->lastname = $lastname;

        return $this;
    }

    public function isDisabled(): ?bool
    {
        return $this->disabled;
    }

    public function setDisabled(bool $disabled): self
    {
        $this->disabled = $disabled;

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

    public function setUpdateAt(?\DateTimeImmutable $updateAt): self
    {
        $this->updateAt = $updateAt;

        return $this;
    }

    /**
     * @return Collection<int, OptionUser>
     */
    public function getOptionsUser(): Collection
    {
        return $this->optionsUser;
    }

    public function addOptionsUser(OptionUser $optionsUser): self
    {
        if (!$this->optionsUser->contains($optionsUser)) {
            $this->optionsUser->add($optionsUser);
            $optionsUser->setUser($this);
        }

        return $this;
    }

    public function removeOptionsUser(OptionUser $optionsUser): self
    {
        if ($this->optionsUser->removeElement($optionsUser)) {
            // set the owning side to null (unless already changed)
            if ($optionsUser->getUser() === $this) {
                $optionsUser->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @param Collection $optionsUsers
     * @return $this
     */
    public function removeAllOptionsUser(Collection $optionsUsers): self
    {
        foreach ($optionsUsers as $optionsUser) {
            if ($this->optionsUser->removeElement($optionsUser)) {
                // set the owning side to null (unless already changed)
                if ($optionsUser->getUser() === $this) {
                    $optionsUser->setUser(null);
                }
            }
        }
        return $this;
    }

    /**
     * Retourne un UserOption en fonction de sa clé
     * @param string $key
     * @return OptionUser|null
     */
    public function getOptionUserByKey(string $key): ?OptionUser
    {
        $result = $this->getOptionsUser()->filter(function (OptionUser $optionUser) use ($key) {
            return $optionUser->getKey() === $key;
        });
        if (!($result->first() instanceof OptionUser)) {
            return null;
        }
        return $result->first();
    }

    /**
     * Retourne une date formatée en string
     * @param string $dateName - valeur update ou create
     * @return string
     */
    public function getFormatDate(string $dateName = 'update'): string
    {
        $format = 'l d F Y H:i:s';
        return match ($dateName) {
            'update' => $this->getUpdateAt()?->format($format),
            'create' => $this->getCreatedAt()?->format($format),
            default => '',
        };
    }

    public function isAnonymous(): ?bool
    {
        return $this->anonymous;
    }

    public function setAnonymous(bool $anonymous): self
    {
        $this->anonymous = $anonymous;

        return $this;
    }

    /**
     * @return Collection<int, Notification>
     */
    public function getNotifications(): Collection
    {
        return $this->notifications;
    }

    public function addNotification(Notification $notification): self
    {
        if (!$this->notifications->contains($notification)) {
            $this->notifications->add($notification);
            $notification->setUser($this);
        }

        return $this;
    }

    public function removeNotification(Notification $notification): self
    {
        if ($this->notifications->removeElement($notification)) {
            // set the owning side to null (unless already changed)
            if ($notification->getUser() === $this) {
                $notification->setUser(null);
            }
        }

        return $this;
    }

    public function isFounder(): ?bool
    {
        return $this->founder;
    }

    public function setFounder(bool $founder): self
    {
        $this->founder = $founder;

        return $this;
    }

    /**
     * @return Collection<int, UserData>
     */
    public function getUserData(): Collection
    {
        return $this->userData;
    }

    public function addUserData(UserData $userData): self
    {
        if (!$this->userData->contains($userData)) {
            $this->userData->add($userData);
            $userData->setUser($this);
        }

        return $this;
    }

    public function removeUserData(UserData $userData): self
    {
        if ($this->userData->removeElement($userData)) {
            // set the owning side to null (unless already changed)
            if ($userData->getUser() === $this) {
                $userData->setUser(null);
            }
        }

        return $this;
    }

    /**
     * Retourne un UserData en fonction de sa clé
     * @param string $key
     * @return UserData|null
     */
    public function getUserDataByKey(string $key): ?UserData
    {
        $result = $this->getUserData()->filter(function (UserData $userData) use ($key) {
            return $userData->getKey() === $key;
        });
        if (!($result->first() instanceof UserData)) {
            return null;
        }
        return $result->first();
    }

    /**
     * Valeur d'une donnée de l'utilisateur, null si elle n'est pas enregistrée
     * @param string $key
     * @return string|null
     */
    public function getUserDataValue(string $key): ?string
    {
        return $this->getUserDataByKey($key)?->getValue();
    }

    /**
     * Enregistre la valeur d'une donnée de l'utilisateur, en la créant si besoin
     * @param string $key
     * @param string $value
     * @return UserData donnée à sauvegarder
     */
    public function setUserDataValue(string $key, string $value): UserData
    {
        $userData = $this->getUserDataByKey($key);
        if ($userData === null) {
            $userData = (new UserData())->setKey($key);
            $this->addUserData($userData);
        }
        return $userData->setValue($value);
    }

    /**
     * @return Collection<int, Media>
     */
    public function getMedias(): Collection
    {
        return $this->medias;
    }

    public function addMedia(Media $media): static
    {
        if (!$this->medias->contains($media)) {
            $this->medias->add($media);
            $media->setUser($this);
        }

        return $this;
    }

    public function removeMedia(Media $media): static
    {
        if ($this->medias->removeElement($media)) {
            // set the owning side to null (unless already changed)
            if ($media->getUser() === $this) {
                $media->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Page>
     */
    public function getPages(): Collection
    {
        return $this->pages;
    }

    public function addPage(Page $page): static
    {
        if (!$this->pages->contains($page)) {
            $this->pages->add($page);
            $page->setUsers($this);
        }

        return $this;
    }

    public function removePage(Page $page): static
    {
        if ($this->pages->removeElement($page)) {
            // set the owning side to null (unless already changed)
            if ($page->getUsers() === $this) {
                $page->setUsers(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Faq>
     */
    public function getFaqs(): Collection
    {
        return $this->faqs;
    }

    public function addFaq(Faq $faq): static
    {
        if (!$this->faqs->contains($faq)) {
            $this->faqs->add($faq);
            $faq->setUsers($this);
        }

        return $this;
    }

    public function removeFaq(Faq $faq): static
    {
        if ($this->faqs->removeElement($faq)) {
            // set the owning side to null (unless already changed)
            if ($faq->getUsers() === $this) {
                $faq->setUsers(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, SqlManager>
     */
    public function getSqlManagers(): Collection
    {
        return $this->sqlManagers;
    }

    public function addSqlManager(SqlManager $sqlManager): static
    {
        if (!$this->sqlManagers->contains($sqlManager)) {
            $this->sqlManagers->add($sqlManager);
            $sqlManager->setUsers($this);
        }

        return $this;
    }

    public function removeSqlManager(SqlManager $sqlManager): static
    {
        if ($this->sqlManagers->removeElement($sqlManager)) {
            // set the owning side to null (unless already changed)
            if ($sqlManager->getUsers() === $this) {
                $sqlManager->setUsers(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Menu>
     */
    public function getMenus(): Collection
    {
        return $this->menus;
    }

    public function addMenu(Menu $menu): static
    {
        if (!$this->menus->contains($menu)) {
            $this->menus->add($menu);
            $menu->setUsers($this);
        }

        return $this;
    }

    public function removeMenu(Menu $menu): static
    {
        if ($this->menus->removeElement($menu)) {
            // set the owning side to null (unless already changed)
            if ($menu->getUsers() === $this) {
                $menu->setUsers(null);
            }
        }

        return $this;
    }

    public function getAvatar(): ?string
    {
        return $this->avatar;
    }

    public function setAvatar(?string $avatar): static
    {
        $this->avatar = $avatar;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }
}
