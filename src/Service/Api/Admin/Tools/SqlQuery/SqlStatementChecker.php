<?php

declare(strict_types=1);
/**
 * Contrôle d'une requête du gestionnaire SQL avant son enregistrement ou son exécution en lecture seule
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Service\Api\Admin\Tools\SqlQuery;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Symfony\Component\Translation\TranslatableMessage;

use function Symfony\Component\Translation\t;

final readonly class SqlStatementChecker
{
    /**
     * Premiers mots d'une requête de lecture
     * @var string[]
     */
    public const array ALLOWED_STATEMENTS = ['SELECT', 'WITH', 'SHOW', 'DESCRIBE', 'DESC', 'EXPLAIN'];

    /**
     * Mots et fonctions que la transaction en lecture seule n'arrête pas : fichiers du serveur, administration
     * @var string[]
     */
    private const array MYSQL_FORBIDDEN = ['/\bINTO\s+(OUTFILE|DUMPFILE)\b/i', '/\bLOAD_FILE\s*\(/i'];

    /**
     * @var string[]
     */
    private const array POSTGRESQL_FORBIDDEN = [
        '/\b(pg_terminate_backend|pg_cancel_backend|pg_reload_conf|pg_read_file|pg_read_binary_file|pg_stat_file|' .
        'pg_ls_\w+|lo_import|lo_export|set_config|dblink\w*)\s*\(/i',
    ];

    public function __construct(private Connection $connection) {}

    /**
     * Motif du refus d'une requête pour la base connectée, null si elle est acceptée
     * @param string $sql
     * @return TranslatableMessage|null
     */
    public function check(string $sql): ?TranslatableMessage
    {
        return self::analyse($sql, $this->connection->getDatabasePlatform() instanceof PostgreSQLPlatform);
    }

    /**
     * Une seule instruction, premier mot de lecture, ni EXPLAIN ANALYZE ni fonction refusée, chaînes et
     * commentaires mis à part selon les règles de la plateforme. MySQL est lu avec et sans l'échappement par barre
     * oblique inverse (sql_mode NO_BACKSLASH_ESCAPES) : la requête doit passer les deux lectures
     * @param string $sql
     * @param bool $postgresql
     * @return TranslatableMessage|null
     */
    public static function analyse(string $sql, bool $postgresql): ?TranslatableMessage
    {
        foreach ($postgresql ? [true] : [true, false] as $backslashEscapes) {
            $refusal = self::analyseCode(self::stripLiterals($sql, $postgresql, $backslashEscapes), $postgresql);
            if ($refusal !== null) {
                return $refusal;
            }
        }
        return null;
    }

    /**
     * Motif du refus d'une requête déjà débarrassée de ses chaînes et commentaires
     * @param string|null $code texte de stripLiterals()
     * @param bool $postgresql
     * @return TranslatableMessage|null
     */
    private static function analyseCode(?string $code, bool $postgresql): ?TranslatableMessage
    {
        if ($code === null) {
            return t('sql_manager.validation.executable_comment', domain: 'sql_manager');
        }
        $code = trim((string) preg_replace('/;\s*$/', '', trim($code)));
        if ($code === '') {
            return null;
        }
        if (str_contains($code, ';')) {
            return t('sql_manager.validation.multiple_statements', domain: 'sql_manager');
        }

        preg_match('/^[\s(]*([A-Za-z_]\w*)/', $code, $matches);
        $statement = strtoupper($matches[1] ?? '');
        if (!in_array($statement, self::ALLOWED_STATEMENTS, true)) {
            return t(
                'sql_manager.validation.statement',
                ['statement' => $statement !== '' ? $statement : mb_substr($code, 0, 20)],
                'sql_manager',
            );
        }
        if ($statement === 'EXPLAIN' && preg_match('/\bANALY[SZ]E\b/i', $code) === 1) {
            return t('sql_manager.validation.explain_analyze', domain: 'sql_manager');
        }

        foreach ($postgresql ? self::POSTGRESQL_FORBIDDEN : self::MYSQL_FORBIDDEN as $pattern) {
            if (preg_match($pattern, $code, $found) === 1) {
                $keyword = strtoupper((string) preg_replace('/\s+|\($/', ' ', $found[0]));
                return t('sql_manager.validation.forbidden', ['keyword' => trim($keyword)], 'sql_manager');
            }
        }
        return null;
    }

    /**
     * Texte de la requête sans ses chaînes ni ses commentaires, chacun remplacé par une espace. Les règles suivent la
     * plateforme : une chaîne mal lue pourrait cacher un « ; » ou un mot refusé. Un identifiant entre guillemets garde
     * ses mots, qui peuvent nommer une fonction refusée. Null pour un commentaire exécutable MySQL ou MariaDB
     * (« /*! … *\/ », « /*M! … *\/ »), que le serveur exécute
     * @param string $sql
     * @param bool $postgresql
     * @param bool $backslashEscapes MySQL : la barre oblique inverse échappe dans une chaîne
     * @return string|null
     */
    public static function stripLiterals(string $sql, bool $postgresql, bool $backslashEscapes = true): ?string
    {
        $out = '';
        $length = strlen($sql);
        $i = 0;
        while ($i < $length) {
            $char = $sql[$i];
            $next = $sql[$i + 1] ?? '';

            if ($char === '-' && $next === '-' && ($postgresql || self::isMysqlDashComment($sql, $i))) {
                $end = strpos($sql, "\n", $i);
                $i = $end === false ? $length : $end;
                $out .= ' ';
                continue;
            }
            if ($char === '#' && !$postgresql) {
                $end = strpos($sql, "\n", $i);
                $i = $end === false ? $length : $end;
                $out .= ' ';
                continue;
            }
            if ($char === '/' && $next === '*') {
                if (!$postgresql && self::isExecutableComment($sql, $i)) {
                    return null;
                }
                $end = strpos($sql, '*/', $i + 2);
                $i = $end === false ? $length : $end + 2;
                $out .= ' ';
                continue;
            }
            if ($char === '\'' || $char === '"' || ($char === '`' && !$postgresql)) {
                $escapes = !$postgresql
                    ? $backslashEscapes && $char !== '`'
                    : $char === '\'' && self::isEscapeString($sql, $i);
                $end = self::skipQuoted($sql, $i, $char, $escapes);
                $identifier = $char === '`' || ($char === '"' && $postgresql);
                $out .= match (true) {
                    $identifier => ' ' . preg_replace('/\W+/', ' ', substr($sql, $i + 1, $end - $i - 1)) . ' ',
                    $char === '\'' => '\'\'',
                    default => ' ',
                };
                $i = $end;
                continue;
            }
            if (
                $char === '$' &&
                $postgresql &&
                ($i === 0 || preg_match('/[\w$]/', $sql[$i - 1]) !== 1) &&
                preg_match('/\G\$([A-Za-z_]\w*)?\$/', $sql, $tag, 0, $i) === 1
            ) {
                $end = strpos($sql, $tag[0], $i + strlen($tag[0]));
                $i = $end === false ? $length : $end + strlen($tag[0]);
                $out .= '\'\'';
                continue;
            }
            $out .= $char;
            $i++;
        }
        return $out;
    }

    /**
     * Commentaire « /*! » de MySQL ou « /*M! » de MariaDB, dont le contenu est exécuté
     * @param string $sql
     * @param int $i position de la barre oblique
     * @return bool
     */
    private static function isExecutableComment(string $sql, int $i): bool
    {
        $after = $sql[$i + 2] ?? '';
        return $after === '!' || (strtoupper($after) === 'M' && ($sql[$i + 3] ?? '') === '!');
    }

    /**
     * MySQL ne lit « -- » comme un commentaire que suivi d'une espace, d'un caractère de contrôle ou de la fin
     * @param string $sql
     * @param int $i
     * @return bool
     */
    private static function isMysqlDashComment(string $sql, int $i): bool
    {
        $after = $sql[$i + 2] ?? '';
        return $after === '' || ord($after) <= 32;
    }

    /**
     * Chaîne PostgreSQL E'…', la seule où la barre oblique inverse échappe
     * @param string $sql
     * @param int $i position de l'apostrophe
     * @return bool
     */
    private static function isEscapeString(string $sql, int $i): bool
    {
        $before = $i >= 1 ? $sql[$i - 1] : '';
        $beforePrefix = $i >= 2 ? $sql[$i - 2] : '';
        return ($before === 'E' || $before === 'e') && preg_match('/\w/', $beforePrefix) !== 1;
    }

    /**
     * Position qui suit la fin d'un texte entre $quote : le guillemet doublé reste dans le texte, la barre oblique
     * inverse échappe le caractère suivant si $escapes
     * @param string $sql
     * @param int $start position du guillemet ouvrant
     * @param string $quote
     * @param bool $escapes
     * @return int
     */
    private static function skipQuoted(string $sql, int $start, string $quote, bool $escapes): int
    {
        $length = strlen($sql);
        $i = $start + 1;
        while ($i < $length) {
            if ($escapes && $sql[$i] === '\\') {
                $i += 2;
                continue;
            }
            if ($sql[$i] === $quote) {
                if (($sql[$i + 1] ?? '') === $quote) {
                    $i += 2;
                    continue;
                }
                return $i + 1;
            }
            $i++;
        }
        return $length;
    }
}
