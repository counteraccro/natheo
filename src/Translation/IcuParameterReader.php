<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Noms des paramètres d'un message ICU ({count}, {name}), sans le texte des branches plural / select
 */

namespace App\Translation;

final class IcuParameterReader
{
    /**
     * Types d'argument dont les branches sont des textes
     * @var string[]
     */
    private const array BRANCH_TYPES = ['plural', 'select', 'selectordinal'];

    /**
     * Paramètres du message, triés et sans doublon
     * @param string $message
     * @return string[]
     */
    public static function read(string $message): array
    {
        $parameters = [];
        $offset = 0;
        self::readText($message, $offset, $parameters);

        $parameters = array_values(array_unique($parameters));
        sort($parameters);
        return $parameters;
    }

    /**
     * Lit un texte jusqu'à l'accolade fermante de son niveau ; le nom d'un argument est retenu, les branches
     * d'un plural / select sont lues comme des textes
     * @param string $message
     * @param int $offset position courante, avancée après le texte lu
     * @param string[] $parameters noms trouvés
     * @return void
     */
    private static function readText(string $message, int &$offset, array &$parameters): void
    {
        $length = strlen($message);
        while ($offset < $length) {
            $char = $message[$offset++];
            if ($char === '}') {
                return;
            }
            if ($char !== '{') {
                continue;
            }
            $end = strcspn($message, '{}', $offset) + $offset;
            $parts = array_map('trim', explode(',', substr($message, $offset, $end - $offset), 3));
            $offset = $end;
            if (preg_match('/^[A-Za-z_]\w*$/', $parts[0]) === 1) {
                $parameters[] = $parts[0];
            }
            if (!in_array($parts[1] ?? '', self::BRANCH_TYPES, true)) {
                self::readText($message, $offset, $parameters);
                continue;
            }
            // Branches : « clé {texte} » jusqu'à l'accolade fermante de l'argument
            while ($offset < $length && $message[$offset] === '{') {
                $offset++;
                self::readText($message, $offset, $parameters);
                $offset = strcspn($message, '{}', $offset) + $offset;
            }
            $offset++;
        }
    }
}
