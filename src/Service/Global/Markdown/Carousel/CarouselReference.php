<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Référence à un carrousel dans un texte Markdown, seule sur sa ligne : [[carousel:3]]
 */

namespace App\Service\Global\Markdown\Carousel;

final class CarouselReference
{
    /**
     * Texte placé avant l'identifiant
     */
    public const string PREFIX = '[[carousel:';

    /**
     * Texte placé après l'identifiant
     */
    public const string SUFFIX = ']]';

    /**
     * Identifiant limité à neuf chiffres, la capacité d'une colonne entière
     */
    private const string REFERENCE = '\[\[carousel:([1-9]\d{0,8})\]\]';

    /**
     * Référence au carrousel $id
     * @param int $id
     * @return string
     */
    public static function format(int $id): string
    {
        return self::PREFIX . $id . self::SUFFIX;
    }

    /**
     * Identifiant d'une ligne qui contient seulement une référence, null sinon
     * @param string $line
     * @return int|null
     */
    public static function parseLine(string $line): ?int
    {
        return preg_match('/^' . self::REFERENCE . '[ \t]*$/D', $line, $match) === 1 ? (int) $match[1] : null;
    }

    /**
     * Identifiants cités par un texte, sans doublon, dans l'ordre d'apparition
     * @param string $markdown
     * @return int[]
     */
    public static function findIds(string $markdown): array
    {
        preg_match_all('/' . self::REFERENCE . '/', $markdown, $matches);
        return array_values(array_unique(array_map(intval(...), $matches[1])));
    }

    /**
     * Texte sans les lignes de référence, citées ou en élément de liste comprises
     * @param string $markdown
     * @return string
     */
    public static function strip(string $markdown): string
    {
        return (string) preg_replace('/^(?:[ \t>*+-]|\d{1,9}[.)])*' . self::REFERENCE . '[ \t]*\r?$/m', '', $markdown);
    }
}
