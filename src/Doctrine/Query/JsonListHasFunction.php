<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fonction DQL JSON_LIST_HAS(colonne, 'clé', entier) : 1 si la liste d'une clé d'un objet JSON contient l'entier, 0
 * sinon ou sans cette clé
 */

namespace App\Doctrine\Query;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\AST\Literal;
use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType;

class JsonListHasFunction extends FunctionNode
{
    private Node|string $column;

    private Literal $key;

    private Node|string $value;

    /**
     * @param Parser $parser
     * @return void
     */
    public function parse(Parser $parser): void
    {
        $parser->match(TokenType::T_IDENTIFIER);
        $parser->match(TokenType::T_OPEN_PARENTHESIS);
        $this->column = $parser->StringPrimary();
        $parser->match(TokenType::T_COMMA);
        $this->key = $parser->Literal();
        $parser->match(TokenType::T_COMMA);
        $this->value = $parser->ArithmeticPrimary();
        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }

    /**
     * Fonctions plutôt que les opérateurs -> et @> de PostgreSQL, que la mise en forme du SQL des listes sépare
     * @param SqlWalker $sqlWalker
     * @return string
     */
    public function getSql(SqlWalker $sqlWalker): string
    {
        $connection = $sqlWalker->getConnection();
        $column = $sqlWalker->walkStringPrimary($this->column);
        $value = $sqlWalker->walkArithmeticPrimary($this->value);
        $condition =
            $connection->getDatabasePlatform() instanceof PostgreSQLPlatform
                ? sprintf(
                    'jsonb_contains(jsonb_extract_path(CAST(%s AS JSONB), %s), CAST(CAST(%s AS TEXT) AS JSONB))',
                    $column,
                    $connection->quote($this->key->value),
                    $value,
                )
                : sprintf(
                    'JSON_CONTAINS(%s, CAST(%s AS CHAR), %s)',
                    $column,
                    $value,
                    $connection->quote('$.' . $this->key->value),
                );
        return 'CASE WHEN ' . $condition . ' THEN 1 ELSE 0 END';
    }
}
