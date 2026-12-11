<?php

declare(strict_types=1);
/**
 * Contrôle que les traductions sont complètes dans toutes les langues supportées
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Tests\Translation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

class TranslationCompletenessTest extends TestCase
{
    private const LOCALES = ['fr', 'en', 'es'];

    /**
     * @return array<string, array{string}>
     */
    public static function domainProvider(): array
    {
        $domains = [];
        foreach (glob(self::getDirectory() . '/*.fr.yaml') as $file) {
            $domain = basename($file, '.fr.yaml');
            $domains[$domain] = [$domain];
        }
        return $domains;
    }

    /**
     * Aucune valeur ne garde le marqueur `__` laissé par translation:extract
     * @param string $domain
     * @return void
     */
    #[DataProvider('domainProvider')]
    public function testNoUntranslatedValue(string $domain): void
    {
        foreach (self::LOCALES as $locale) {
            $untranslated = array_keys(
                array_filter(
                    $this->getValues($domain, $locale),
                    fn(string $value) => str_starts_with($value, '__') || str_contains($value, '{__'),
                ),
            );

            $this->assertSame([], $untranslated, 'Valeurs non traduites en ' . $locale . ' pour ' . $domain);
        }
    }

    /**
     * Une valeur utilise les mêmes paramètres ICU dans toutes les langues
     * @param string $domain
     * @return void
     */
    #[DataProvider('domainProvider')]
    public function testSameParametersInAllLocales(string $domain): void
    {
        $reference = $this->getValues($domain, 'fr');

        foreach (array_diff(self::LOCALES, ['fr']) as $locale) {
            $mismatches = [];
            foreach ($this->getValues($domain, $locale) as $key => $value) {
                if (isset($reference[$key]) && $this->getParameters($value) !== $this->getParameters($reference[$key])) {
                    $mismatches[] = $key;
                }
            }

            $this->assertSame([], $mismatches, 'Paramètres différents entre fr et ' . $locale . ' pour ' . $domain);
        }
    }

    /**
     * Retourne les noms des paramètres d'un message, sans le texte des branches plural / select
     * @param string $value
     * @return string[]
     */
    private function getParameters(string $value): array
    {
        $parameters = [];
        $offset = 0;
        $this->readParameters($value, $offset, $parameters);

        $parameters = array_unique($parameters);
        sort($parameters);
        return $parameters;
    }

    /**
     * Lit un texte ICU jusqu'à l'accolade fermante de son niveau ; le nom d'un argument est retenu, les branches
     * d'un plural / select sont lues comme des textes
     * @param string $value
     * @param int $offset position courante, avancée après le texte lu
     * @param string[] $parameters noms trouvés
     * @return void
     */
    private function readParameters(string $value, int &$offset, array &$parameters): void
    {
        $length = strlen($value);
        while ($offset < $length) {
            $char = $value[$offset++];
            if ($char === '}') {
                return;
            }
            if ($char !== '{') {
                continue;
            }
            $end = strcspn($value, '{}', $offset) + $offset;
            $parts = array_map('trim', explode(',', substr($value, $offset, $end - $offset), 3));
            $offset = $end;
            if (preg_match('/^[A-Za-z_]\w*$/', $parts[0]) === 1) {
                $parameters[] = $parts[0];
            }
            if (!in_array($parts[1] ?? '', ['plural', 'select', 'selectordinal'], true)) {
                $this->readParameters($value, $offset, $parameters);
                continue;
            }
            // Branches : « clé {texte} » jusqu'à l'accolade fermante de l'argument
            while ($offset < $length && $value[$offset] === '{') {
                $offset++;
                $this->readParameters($value, $offset, $parameters);
                $offset = strcspn($value, '{}', $offset) + $offset;
            }
            $offset++;
        }
    }

    /**
     * Retourne les valeurs d'un fichier de traduction indexées par clé
     * @param string $domain
     * @param string $locale
     * @return array<string, string>
     */
    private function getValues(string $domain, string $locale): array
    {
        $file = self::getDirectory() . '/' . $domain . '.' . $locale . '.yaml';
        $this->assertFileExists($file);

        $values = [];
        foreach (Yaml::parseFile($file) ?? [] as $key => $value) {
            $values[(string) $key] = (string) $value;
        }
        return $values;
    }

    /**
     * Dossier des traductions
     * @return string
     */
    private static function getDirectory(): string
    {
        return dirname(__DIR__, 2) . '/translations';
    }
}
