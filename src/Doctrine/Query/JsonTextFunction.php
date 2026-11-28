<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fonction DQL JSON_TEXT(colonne) : texte normalisé d'une colonne JSON, barres obliques non échappées
 */

namespace App\Doctrine\Query;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType;

class JsonTextFunction extends FunctionNode
{
    private Node|string $expression;

    /**
     * @param Parser $parser
     * @return void
     */
    public function parse(Parser $parser): void
    {
        $parser->match(TokenType::T_IDENTIFIER);
        $parser->match(TokenType::T_OPEN_PARENTHESIS);
        $this->expression = $parser->StringPrimary();
        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }

    /**
     * PostgreSQL garde le texte reçu dans une colonne json : jsonb le normalise
     * @param SqlWalker $sqlWalker
     * @return string
     */
    public function getSql(SqlWalker $sqlWalker): string
    {
        $sql = $sqlWalker->walkStringPrimary($this->expression);
        if ($sqlWalker->getConnection()->getDatabasePlatform() instanceof PostgreSQLPlatform) {
            return 'CAST(CAST(' . $sql . ' AS JSONB) AS TEXT)';
        }
        // Jeu de caractères explicite : la collation par défaut d'utf8mb4, celle des tables, et non celle de la connexion
        return 'CAST(' . $sql . ' AS CHAR CHARACTER SET utf8mb4)';
    }
}
