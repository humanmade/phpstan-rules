<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use PhpParser\Node;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Unset_;
use PhpParser\NodeVisitorAbstract;

/**
 * Tags every node inside a closure or arrow function with the start positions of the
 * closures around it, outermost first. A class or function declared inside a closure
 * starts a new list, since its code doesn't run as part of the closure.
 *
 * Collectors read the tag to tell which closure a call or input read belongs to, since
 * the scope only names the enclosing function. It also tags request superglobals that
 * are assigned to or unset.
 */
final class EnclosingClosureVisitor extends NodeVisitorAbstract
{
	public const ATTRIBUTE = 'hmEnclosingClosures';
	public const SUPERGLOBAL_WRITE_ATTRIBUTE = 'hmSuperglobalWrite';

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

		if ($node instanceof Assign || $node instanceof AssignOp || $node instanceof AssignRef) {
			$this->tagSuperglobalTarget($node->var);
		} elseif ($node instanceof Unset_) {
			foreach ($node->vars as $var) {
				$this->tagSuperglobalTarget($var);
			}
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

	/**
	 * Marks a request superglobal that is assigned to or unset, such as `$_POST` in
	 * `$_POST['key'] = 1`, so it isn't taken for a read of request input.
	 */
	private function tagSuperglobalTarget(Node $target): void
	{
		while ($target instanceof ArrayDimFetch) {
			$target = $target->var;
		}

		if ($target instanceof Variable && CallAnalyser::isRequestVariable($target)) {
			$target->setAttribute(self::SUPERGLOBAL_WRITE_ATTRIBUTE, true);
		}
	}
}
