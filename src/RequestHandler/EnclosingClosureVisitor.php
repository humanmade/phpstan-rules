<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\NodeVisitorAbstract;

/**
 * Tags every node inside a closure or arrow function with the start positions of the
 * closures around it, outermost first.
 *
 * Collectors read the tag to tell which closure a call or input read belongs to, since
 * the scope only names the enclosing function.
 */
final class EnclosingClosureVisitor extends NodeVisitorAbstract
{
	public const ATTRIBUTE = 'hmEnclosingClosures';

	/** @var list<int> */
	private array $closures = [];

	public function beforeTraverse(array $nodes): ?array
	{
		$this->closures = [];

		return null;
	}

	public function enterNode(Node $node): ?Node
	{
		if ($this->closures !== []) {
			$node->setAttribute(self::ATTRIBUTE, $this->closures);
		}

		if ($node instanceof Closure || $node instanceof ArrowFunction) {
			$this->closures[] = $node->getStartFilePos();
		}

		return null;
	}

	public function leaveNode(Node $node): ?Node
	{
		if ($node instanceof Closure || $node instanceof ArrowFunction) {
			array_pop($this->closures);
		}

		return null;
	}
}
