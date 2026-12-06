<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Génère l'affichage des données personnelles de l'utilisateur on fonction de ses préférences
 */

namespace App\Service\Admin\System\User;

use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Options\OptionUser;

class PersonalData
{
    /**
     * Valeur possible de l'option OU_DEFAULT_PERSONAL_DATA_RENDER
     * anonyme
     * @var string
     */
    const OU_PERSONAL_DATA_RENDER_ANONYME = 'anonyme';

    /**
     * Valeur possible de l'option OU_DEFAULT_PERSONAL_DATA_RENDER
     * email
     * @var string
     */
    const OU_PERSONAL_DATA_RENDER_EMAIL = 'email';

    /**
     * Valeur possible de l'option OU_DEFAULT_PERSONAL_DATA_RENDER
     * login
     * @var string
     */
    const OU_PERSONAL_DATA_RENDER_LOGIN = 'login';

    /**
     * Valeur possible de l'option OU_DEFAULT_PERSONAL_DATA_RENDER
     * name
     * @var string
     */
    const OU_PERSONAL_DATA_RENDER_NAME = 'name';

    /**
     * Tableau des options de rendu
     * @var array|string[]
     */
    private array $optionsRender = [
        self::OU_PERSONAL_DATA_RENDER_ANONYME,
        self::OU_PERSONAL_DATA_RENDER_EMAIL,
        self::OU_PERSONAL_DATA_RENDER_LOGIN,
        self::OU_PERSONAL_DATA_RENDER_NAME,
    ];

    /**
     * @var User
     */
    private User $user;

    /**
     * @var string
     */
    private string $optionRender = '';

    /**
     * Construct
     * @param User $user
     * @param string $optionRender
     */
    public function __construct(User $user, string $optionRender = self::OU_PERSONAL_DATA_RENDER_ANONYME)
    {
        $this->user = $user;
        $this->optionRender = $optionRender;
    }

    /**
     * Nom affiché de $user selon sa préférence d'affichage, null pour un utilisateur supprimé
     * @param User|null $user
     * @return string|null
     */
    public static function nameOf(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }
        $render = $user->getOptionUserByKey(OptionUser::OU_DEFAULT_PERSONAL_DATA_RENDER->value)?->getValue();
        return (new self($user, $render ?? self::OU_PERSONAL_DATA_RENDER_ANONYME))->getPersonalData();
    }

    /**
     * Retourne les données personnelles de l'utilisateur en fonction de ses préférences
     * @return string
     */
    public function getPersonalData(): string
    {
        $this->checkOptionRender();
        return match ($this->optionRender) {
            self::OU_PERSONAL_DATA_RENDER_EMAIL => $this->getEmail(),
            self::OU_PERSONAL_DATA_RENDER_LOGIN => $this->getLogin(),
            self::OU_PERSONAL_DATA_RENDER_NAME => $this->getName(),
            default => 'Anonyme',
        };
    }

    /**
     * Retourne l'adresse email de l'user
     * @return string|null
     */
    private function getEmail(): ?string
    {
        return $this->user->getEmail();
    }

    /**
     * Retourne le login de l'user s'il existe
     * @return string|null
     */
    private function getLogin(): ?string
    {
        if (empty($this->user->getLogin())) {
            return $this->getEmail();
        }
        return $this->user->getLogin();
    }

    /**
     * Retourne le nom et prénom ou nom ou prénom du user s'il existe
     * @return string|null
     */
    private function getName(): ?string
    {
        if (empty($this->user->getFirstname()) && empty($this->user->getLastname())) {
            return $this->getLogin();
        }
        return $this->user->getLastname() . ' ' . $this->user->getFirstname();
    }

    /**
     * Vérification si l'option optionRender existe bien
     * SI ce n'est pas le cas, la valeur anonyme est prise par défaut
     * @return void
     */
    private function checkOptionRender(): void
    {
        if (!in_array($this->optionRender, $this->optionsRender)) {
            $this->optionRender = self::OU_PERSONAL_DATA_RENDER_ANONYME;
        }
    }
}
