<?php
declare(strict_types=1);

/*
 * This file is part of the Stinger Doctrine-Commons package.
 *
 * (c) Oliver Kotte <oliver.kotte@stinger-soft.net>
 * (c) Florian Meyer <florian.meyer@stinger-soft.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace StingerSoft\DoctrineCommons\DQL;

use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\AST\PathExpression;
use Doctrine\ORM\Query\AST\ArithmeticExpression;
use Doctrine\ORM\Query\AST\InputParameter;
use Doctrine\ORM\Query\AST\Functions\SizeFunction;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\QueryException;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType;

/**
 * This Doctrine function is an extension to the original SizeFunction
 * including the ability to add a list of IN() values to the count/size
 * query.
 *
 * @see SizeFunction
 */
class SizeIn extends FunctionNode {

	/**
	 *
	 * @var PathExpression
	 */
	public PathExpression $collectionPathExpression;

	/**
	 *
	 * @var array<InputParameter|ArithmeticExpression>
	 */
	public array $literals;

	/**
	 * Extends the original SizeFunction by adding an IN()
	 * statement in the end, containing all literals comma separated
	 * to join on in the given original table.column.
	 *
	 * @see \Doctrine\ORM\Query\AST\Functions\FunctionNode::getSql()
	 * @see SizeFunction
	 * {@inheritDoc}
	 *
	 */
	public function getSql(SqlWalker $sqlWalker): string {
		$platform = $sqlWalker->getEntityManager()->getConnection()->getDatabasePlatform();
		$quoteStrategy = $sqlWalker->getEntityManager()->getConfiguration()->getQuoteStrategy();
		$dqlAlias = $this->collectionPathExpression->identificationVariable;
		$assocField = $this->collectionPathExpression->field;

		$qComp = $sqlWalker->getQueryComponent($dqlAlias);
		$class = $qComp['metadata'];
		$assoc = $class->associationMappings[$assocField];
		$sql = 'SELECT COUNT(*) FROM ';

		if($assoc->isOneToMany()) {
			$targetClass = $sqlWalker->getEntityManager()->getClassMetadata($assoc->targetEntity);
			$targetTableAlias = $sqlWalker->getSQLTableAlias($targetClass->getTableName());
			$sourceTableAlias = $sqlWalker->getSQLTableAlias($class->getTableName(), $dqlAlias);

			$sql .= $quoteStrategy->getTableName($targetClass, $platform) . ' ' . $targetTableAlias . ' WHERE ';

			$conditions = array();
			foreach($targetClass->associationMappings[$assoc->mappedBy]->targetToSourceKeyColumns as $targetColumn => $sourceColumn) {
				$conditions[] = $targetTableAlias . '.' . $sourceColumn . ' = ' . $sourceTableAlias . '.' . $quoteStrategy->getColumnName($class->fieldNames[$targetColumn], $class, $platform);
			}
		} else { // many-to-many
			$targetClass = $sqlWalker->getEntityManager()->getClassMetadata($assoc->targetEntity);

			$owningAssoc = $assoc->isOwningSide() ? $assoc : $targetClass->associationMappings[$assoc->mappedBy];
			$joinTable = $owningAssoc->joinTable;

			// SQL table aliases
			$joinTableAlias = $sqlWalker->getSQLTableAlias($joinTable->name);
			$sourceTableAlias = $sqlWalker->getSQLTableAlias($class->getTableName(), $dqlAlias);

			// join to target table
			$sql .= $quoteStrategy->getJoinTableName($owningAssoc, $targetClass, $platform) . ' ' . $joinTableAlias . ' WHERE ';

			$joinColumns = $assoc->isOwningSide() ? $joinTable->joinColumns : $joinTable->inverseJoinColumns;
			$inColumns = $assoc->isOwningSide() ? $joinTable->inverseJoinColumns : $joinTable->joinColumns;

			$conditions = array();
			foreach($joinColumns as $joinColumn) {
				$sourceColumnName = $quoteStrategy->getColumnName($class->fieldNames[$joinColumn->referencedColumnName], $class, $platform);
				$conditions[] = $joinTableAlias . '.' . $joinColumn->name . ' = ' . $sourceTableAlias . '.' . $sourceColumnName;
			}
			$conditions[] = $joinTableAlias . '.' . $inColumns[0]->name . ' IN (' . implode(',', array_map($sqlWalker->walkInParameter(...), $this->literals)) . ')';
		}
		$sql .= implode(' AND ', $conditions);

		return '(' . $sql . ')';
	}

	/**
	 * Extends the original SizeFunction by adding another
	 * parenthesis after the size parenthesis, containing a
	 * comma-separated list of values to WHERE column IN()
	 * the ladder SQL query.
	 *
	 * @throws QueryException
	 * @see \Doctrine\ORM\Query\AST\Functions\FunctionNode::parse()
	 * @see SizeFunction
	 * {@inheritDoc}
	 *
	 */
	public function parse(Parser $parser): void {
		$parser->match(TokenType::T_IDENTIFIER);
		$parser->match(TokenType::T_OPEN_PARENTHESIS);
		$this->collectionPathExpression = $parser->CollectionValuedPathExpression();
		$parser->match(TokenType::T_COMMA);
		$parser->match(TokenType::T_OPEN_PARENTHESIS);
		$literals = array();
		$literals[] = $parser->InParameter();

		while($parser->getLexer()->isNextToken(TokenType::T_COMMA)) {
			$parser->match(TokenType::T_COMMA);
			$literals[] = $parser->InParameter();
		}

		$this->literals = $literals;

		$parser->match(TokenType::T_CLOSE_PARENTHESIS);

		$parser->match(TokenType::T_CLOSE_PARENTHESIS);
	}
}
