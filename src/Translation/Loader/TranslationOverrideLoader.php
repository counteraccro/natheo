<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Chargeur du traducteur : traductions modifiées depuis le back-office, ajoutées après les fichiers livrés
 */

namespace App\Translation\Loader;

use App\Repository\Admin\System\TranslationOverrideRepository;
use Doctrine\DBAL\Exception as DbalException;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Translation\Loader\LoaderInterface;
use Symfony\Component\Translation\MessageCatalogue;
use Symfony\Component\Translation\MessageCatalogueInterface;

#[AutoconfigureTag('translation.loader', ['alias' => self::FORMAT])]
final readonly class TranslationOverrideLoader implements LoaderInterface
{
    /**
     * Format de la ressource déclarée au traducteur pour chaque langue
     * @var string
     */
    public const string FORMAT = 'natheo_override';

    /**
     * Nom de la ressource, sans fichier derrière
     * @var string
     */
    public const string RESOURCE = 'translation_override';

    public function __construct(
        private TranslationOverrideRepository $repository,
        #[Autowire('%translator.default_path%')] private string $translationPath,
    ) {}

    /**
     * Toutes les surcharges de la langue, chacune dans le domaine ICU de son fichier livré quand il l'est
     * @param mixed $resource
     * @param string $locale
     * @param string $domain
     * @return MessageCatalogue
     */
    public function load(mixed $resource, string $locale, string $domain = 'messages'): MessageCatalogue
    {
        $catalogue = new MessageCatalogue($locale);

        try {
            $overrides = $this->repository->findValuesByLocale($locale);
        } catch (DbalException) {
            // Base absente ou pas encore migrée (installation, cache construit sans base)
            return $catalogue;
        }

        $messages = [];
        foreach ($overrides as $override) {
            $messages[$this->catalogueDomain($override['domain'], $locale)][$override['key']] = $override['value'];
        }
        foreach ($messages as $catalogueDomain => $values) {
            $catalogue->add($values, $catalogueDomain);
        }
        return $catalogue;
    }

    /**
     * Domaine du catalogue : avec le suffixe ICU quand le fichier livré de la langue l'utilise
     * @param string $domain
     * @param string $locale
     * @return string
     */
    private function catalogueDomain(string $domain, string $locale): string
    {
        $icuDomain = $domain . MessageCatalogueInterface::INTL_DOMAIN_SUFFIX;
        $files = glob($this->translationPath . DIRECTORY_SEPARATOR . $icuDomain . '.' . $locale . '.*') ?: [];
        return $files === [] ? $domain : $icuDomain;
    }
}
