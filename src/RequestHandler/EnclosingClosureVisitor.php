<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Function_;
use PhpParser\NodeVisitorAbstract;

/**
 * Tags every node inside a closure or arrow function with the start positions of the
 * closures around it, outermost first. A class or function declared inside a closure
 * starts a new list, since its code doesn't run as part of the closure.
 *
 * Collectors read the tag to tell which closure a call or input read belongs to, since
 * the scope only names the enclosing function.
 */
final class EnclosingClosureVisitor extends NodeVisitorAbstract
{
	public const ATTRIBUTE = 'hmEnclosingClosures';

	/** @var list<int> */
	private array $closures = [];

	/** @var list<list<int>> */
	private array $outerClosures = [];

	public function beforeTraverse(array $nodes): ?array
	{
		$this->closures = [];
		$this->outerClosures = [];

		return null;
	}

	public function enterNode(Node $node): ?Node
	{
		if ($this->closures !== []) {
			$node->setAttribute(self::ATTRIBUTE, $this->closures);
		}

		if ($node instanceof Closure || $node instanceof ArrowFunction) {
			$this->closures[] = $node->getStartFilePos();
		} elseif ($node instanceof ClassLike || $node instanceof Function_) {
			$this->outerClosures[] = $this->closures;
			$this->closures = [];
		}

		return null;
	}

	public function leaveNode(Node $node): ?Node
	{
		if ($node instanceof Closure || $node instanceof ArrowFunction) {
			array_pop($this->closures);
		} elseif ($node instanceof ClassLike || $node instanceof Function_) {
			$this->closures = array_pop($this->outerClosures) ?? [];
		}

		return null;
	}
}
