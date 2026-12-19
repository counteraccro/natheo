<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Chemins des champs qui diffèrent entre deux états d'un élément, pour le journal des actions
 */

namespace App\Formatter\Admin\System;

final class ActionLogChangeFormatter
{
    /**
     * Champs jamais comparés : identifiants, dates, droits et valeurs calculées
     * @var string[]
     */
    public const array IGNORED = ['id', 'version', 'createdAt', 'updatedAt', 'permissions', 'can', 'links', 'author'];

    /**
     * Chemins des champs modifiés, dans l'ordre des champs : nom de la propriété, ou translations.<langue>.<champ>
     * pour une liste de traductions. Les compteurs (*Count) et les champs de $ignored sont écartés
     * @param object|array $before
     * @param object|array $after
     * @param string[] $ignored
     * @return string[]
     */
    public static function diff(object|array $before, object|array $after, array $ignored = self::IGNORED): array
    {
        $before = self::normalize($before);
        $after = self::normalize($after);
        if (!is_array($before) || !is_array($after)) {
            return [];
        }

        $translated = self::translatedFields($before['translations'] ?? null, $after['translations'] ?? null);
        $changes = [];
        foreach (array_keys($after + $before) as $field) {
            $field = (string) $field;
            if (in_array($field, [...$ignored, ...$translated], true) || str_ends_with($field, 'Count')) {
                continue;
            }
            $old = $before[$field] ?? null;
            $new = $after[$field] ?? null;
            if ($field === 'translations' && self::isTranslationList($old) && self::isTranslationList($new)) {
                array_push($changes, ...self::diffTranslations($old ?? [], $new ?? [], $ignored));
            } elseif (self::canonical($old) !== self::canonical($new)) {
                $changes[] = $field;
            }
        }
        return $changes;
    }

    /**
     * Champs modifiés d'une liste de traductions, langue par langue
     * @param array $before
     * @param array $after
     * @param string[] $ignored
     * @return string[]
     */
    private static function diffTranslations(array $before, array $after, array $ignored): array
    {
        $before = array_column($before, null, 'locale');
        $after = array_column($after, null, 'locale');
        $changes = [];
        foreach (array_keys($after + $before) as $locale) {
            $old = $before[$locale] ?? [];
            $new = $after[$locale] ?? [];
            foreach (array_keys($new + $old) as $field) {
                if ($field === 'locale' || in_array($field, $ignored, true)) {
                    continue;
                }
                if (self::canonical($old[$field] ?? null) !== self::canonical($new[$field] ?? null)) {
                    $changes[] = 'translations.' . $locale . '.' . $field;
                }
            }
        }
        return $changes;
    }

    /**
     * Champs des traductions, recopiés au premier niveau dans la langue courante (label, title)
     * @param mixed $before
     * @param mixed $after
     * @return string[]
     */
    private static function translatedFields(mixed $before, mixed $after): array
    {
        $fields = [];
        foreach ([$before, $after] as $list) {
            if (self::isTranslationList($list)) {
                foreach ($list ?? [] as $translation) {
                    array_push($fields, ...array_keys($translation));
                }
            }
        }
        return array_values(array_diff(array_unique($fields), ['locale']));
    }

    /**
     * Valeur comparable quel que soit l'ordre des clés d'un objet, que le stockage JSON peut changer
     * @param mixed $value
     * @return mixed
     */
    private static function canonical(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        if (!array_is_list($value)) {
            ksort($value);
        }
        return array_map(self::canonical(...), $value);
    }

    /**
     * Vrai pour null ou une liste d'éléments qui portent chacun une langue
     * @param mixed $value
     * @return bool
     */
    private static function isTranslationList(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }
        if (!is_array($value) || !array_is_list($value)) {
            return false;
        }
        foreach ($value as $item) {
            if (!is_array($item) || !is_scalar($item['locale'] ?? null)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Objets en tableaux de leurs propriétés publiques, dates et enums en valeurs comparables
     * @param mixed $value
     * @return mixed
     */
    private static function normalize(mixed $value): mixed
    {
        return match (true) {
            $value instanceof \DateTimeInterface => $value->format(\DateTimeInterface::ATOM),
            $value instanceof \BackedEnum => $value->value,
            $value instanceof \UnitEnum => $value->name,
            is_object($value) => self::normalize(get_object_vars($value)),
            is_array($value) => array_map(self::normalize(...), $value),
            default => $value,
        };
    }
}
