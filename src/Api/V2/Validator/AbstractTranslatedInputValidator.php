<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Base des validateurs des entrées de l'API, violations écrites avec un message traduisible
 */

namespace App\Api\V2\Validator;

use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Component\Validator\ConstraintValidator;

abstract class AbstractTranslatedInputValidator extends ConstraintValidator
{
    /**
     * Ajoute une violation sur un champ, traduite dans le domaine du message
     * @param TranslatableMessage $message
     * @param string $path
     * @return void
     */
    protected function addViolation(TranslatableMessage $message, string $path): void
    {
        $this->context
            ->buildViolation($message->getMessage(), $message->getParameters())
            ->setTranslationDomain($message->getDomain())
            ->atPath($path)
            ->addViolation();
    }

    /**
     * Traductions dont la langue est une langue du site, envoyée une seule fois ; une violation pour chaque autre.
     * Les contrôles se font pendant le parcours du résultat : sans parcours, aucune violation
     * @template T of object
     * @param T[] $translations objets avec une propriété locale
     * @param string[] $locales langues du site
     * @param string $path champ des traductions
     * @param TranslatableMessage $unknown message d'une langue inconnue, avec {locale}
     * @param TranslatableMessage $duplicate message d'une langue répétée, avec {locale}
     * @return \Generator<int, T> à leur position dans la liste reçue
     */
    protected function filterLocales(
        array $translations,
        array $locales,
        string $path,
        TranslatableMessage $unknown,
        TranslatableMessage $duplicate,
    ): \Generator {
        $seen = [];
        foreach (array_values($translations) as $i => $translation) {
            $locale = $translation->locale;
            $error = match (true) {
                !in_array($locale, $locales, true) => $unknown,
                in_array($locale, $seen, true) => $duplicate,
                default => null,
            };
            if ($error !== null) {
                $this->addViolation(
                    new TranslatableMessage($error->getMessage(), ['{locale}' => $locale], $error->getDomain()),
                    $path . '[' . $i . '].locale',
                );
                continue;
            }
            $seen[] = $locale;
            yield $i => $translation;
        }
    }
}
