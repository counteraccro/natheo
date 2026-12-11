<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Définition d'une option : type, valeur par défaut, règles et libellés
 */

namespace App\Service\Admin\Option;

use App\Enum\Admin\System\Option\OptionType;
use App\Enum\Admin\System\Option\SystemOption;
use Symfony\Component\Translation\TranslatableMessage;

final readonly class OptionDefinition
{
    /**
     * Erreur : valeur obligatoire vide
     * @var string
     */
    public const string ERROR_REQUIRED = 'required';

    /**
     * Erreur : adresse qui ne commence pas par http:// ou https://
     * @var string
     */
    public const string ERROR_URL = 'url';

    /**
     * Erreur : adresse email invalide
     * @var string
     */
    public const string ERROR_EMAIL = 'email';

    /**
     * Erreur : valeur absente des choix
     * @var string
     */
    public const string ERROR_CHOICE = 'choice';

    /**
     * Erreur : langue absente des langues du site
     * @var string
     */
    public const string ERROR_LOCALE = 'locale';

    /**
     * Erreur : valeur d'un type inattendu
     * @var string
     */
    public const string ERROR_TYPE = 'type';

    /**
     * @param \BackedEnum $key cas d'enum dont la valeur est la clé en base et l'identifiant d'API
     * @param string $category identifiant de la catégorie, de même portée
     * @param int $position ordre dans la catégorie
     * @param OptionType $type
     * @param TranslatableMessage $label écrit avec t()
     * @param bool|string $default valeur sans ligne en base ; chaîne vide pour une option traduisible
     * @param array<string, string|TranslatableMessage> $choices valeurs proposées d'une option CHOICE, indexées par valeur
     * @param TranslatableMessage|null $help
     * @param TranslatableMessage|null $placeholder
     * @param bool $required
     * @param bool $translatable une valeur par langue du site
     * @param bool $readOnly jamais modifiée par l'API
     * @param string|null $role rôle demandé en plus de celui du module pour la voir et la modifier
     * @param bool $emptyFallback texte vide remplacé par le libellé du thème, au lieu du texte de la langue par défaut
     * @param bool $public servie par l'API publique
     * @param string|null $module option masquée quand ce module est désactivé
     * @param SystemOption|null $defaultFrom option système dont la valeur sert de valeur par défaut
     */
    public function __construct(
        public \BackedEnum $key,
        public string $category,
        public int $position,
        public OptionType $type,
        public TranslatableMessage $label,
        public bool|string $default = '',
        public array $choices = [],
        public ?TranslatableMessage $help = null,
        public ?TranslatableMessage $placeholder = null,
        public bool $required = false,
        public bool $translatable = false,
        public bool $readOnly = false,
        public ?string $role = null,
        public bool $emptyFallback = false,
        public bool $public = false,
        public ?string $module = null,
        public ?SystemOption $defaultFrom = null,
    ) {}

    /**
     * Identifiant de l'option (clé en base)
     * @return string
     */
    public function getId(): string
    {
        return (string) $this->key->value;
    }

    /**
     * Valeur typée tirée de la valeur enregistrée en base
     * @param string $stored
     * @return bool|string
     */
    public function fromStorage(string $stored): bool|string
    {
        return $this->type === OptionType::BOOLEAN ? $stored === '1' : $stored;
    }

    /**
     * Valeur enregistrée en base d'une valeur typée valide
     * @param bool|string|array<string, string> $value tableau par langue pour une option traduisible
     * @return string
     */
    public function toStorage(bool|string|array $value): string
    {
        if (is_array($value)) {
            return $value === [] ? '' : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        return $value;
    }

    /**
     * Erreur d'une valeur, null si elle est valide. Une option traduisible se valide langue par langue, seule
     * la langue par défaut tient compte de required
     * @param mixed $value
     * @param bool $required
     * @return string|null une constante ERROR_*
     */
    public function validate(mixed $value, ?bool $required = null): ?string
    {
        $required ??= $this->required;
        if ($this->type === OptionType::BOOLEAN) {
            return is_bool($value) ? null : self::ERROR_TYPE;
        }
        if (!is_string($value)) {
            return self::ERROR_TYPE;
        }
        if (trim($value) === '') {
            return $required ? self::ERROR_REQUIRED : null;
        }

        return match ($this->type) {
            OptionType::CHOICE => array_key_exists($value, $this->choices) ? null : self::ERROR_CHOICE,
            OptionType::EMAIL => filter_var($value, FILTER_VALIDATE_EMAIL) !== false ? null : self::ERROR_EMAIL,
            OptionType::URL => filter_var($value, FILTER_VALIDATE_URL) !== false &&
            in_array(parse_url($value, PHP_URL_SCHEME), ['http', 'https'], true)
                ? null
                : self::ERROR_URL,
            OptionType::DATETIME => \DateTimeImmutable::createFromFormat(DATE_ATOM, $value) !== false
                ? null
                : self::ERROR_TYPE,
            default => null,
        };
    }

    /**
     * Erreur des valeurs par langue d'une option traduisible, null si elles sont valides ; seule la langue par défaut
     * tient compte de required
     * @param mixed $values
     * @param string[] $locales langues du site
     * @param string $defaultLocale
     * @return string|null une constante ERROR_*
     */
    public function validateTranslations(mixed $values, array $locales, string $defaultLocale): ?string
    {
        if (!is_array($values)) {
            return self::ERROR_TYPE;
        }
        foreach ($values as $locale => $value) {
            if (!in_array($locale, $locales, true)) {
                return self::ERROR_LOCALE;
            }
            $error = $this->validate($value, $locale === $defaultLocale && $this->required);
            if ($error !== null) {
                return $error;
            }
        }
        if ($this->required && trim((string) ($values[$defaultLocale] ?? '')) === '') {
            return self::ERROR_REQUIRED;
        }
        return null;
    }
}
