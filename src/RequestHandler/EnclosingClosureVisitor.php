<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\Exit_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ElseIf_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\Unset_;
use PhpParser\NodeFinder;
use PhpParser\NodeVisitorAbstract;

/**
 * Tags every node inside a closure or arrow function with the start positions of the
 * closures around it, outermost first. A class or function declared inside a closure
 * starts a new list, since its code doesn't run as part of the closure.
 *
 * Collectors read the tag to tell which closure a call or input read belongs to, since
 * the scope only names the enclosing function. It also tags request superglobals that
 * are assigned to or unset, and each function call with the functions called in the
 * conditions that guard it.
 */
final class EnclosingClosureVisitor extends NodeVisitorAbstract
{
	public const ATTRIBUTE = 'hmEnclosingClosures';
	public const REGISTERED_ATTRIBUTE = 'hmRegisteredClosures';
	private const CALLBACK_ATTRIBUTE = 'hmRegisteredCallback';
	public const GUARDS_ATTRIBUTE = 'hmGuardFunctions';
	public const SUPERGLOBAL_WRITE_ATTRIBUTE = 'hmSuperglobalWrite';

	private const CALLBACK_REGISTRATION_FUNCTIONS = ['add_action', 'add_filter', 'register_shutdown_function'];
	private const CALLBACK_ARRAY_FUNCTIONS = ['register_rest_route', 'wp_register_ability'];

	/** @var list<array{int, bool}> Start position of each closure around the node, and whether it is only registered as a callback. */
	private array $closures = [];

	/** @var list<list<array{int, bool}>> */
	private array $outerClosures = [];

	/** @var list<Node> The nodes around the one being entered, outermost first. */
	private array $ancestors = [];

	public function beforeTraverse(array $nodes): ?array
	{
		$this->closures = [];
		$this->outerClosures = [];
		$this->ancestors = [];

		return null;
	}

	public function enterNode(Node $node): ?Node
	{
		if ($this->closures !== []) {
			$node->setAttribute(self::ATTRIBUTE, array_column($this->closures, 0));
			$node->setAttribute(self::REGISTERED_ATTRIBUTE, array_column(array_filter($this->closures, static fn (array $closure): bool => $closure[1]), 0));
		}

		if ($node instanceof FuncCall) {
			$this->tagRegisteredCallbacks($node);
			$node->setAttribute(self::GUARDS_ATTRIBUTE, $this->guardFunctions($node));
		}

		if ($node instanceof Assign || $node instanceof AssignOp || $node instanceof AssignRef) {
			$this->tagSuperglobalTarget($node->var);
		} elseif ($node instanceof Unset_) {
			foreach ($node->vars as $var) {
				$this->tagSuperglobalTarget($var);
			}
		}

		if ($node instanceof Closure || $node instanceof ArrowFunction) {
			$this->closures[] = [$node->getStartFilePos(), $node->getAttribute(self::CALLBACK_ATTRIBUTE) === true];
		} elseif ($node instanceof ClassLike || $node instanceof Function_) {
			$this->outerClosures[] = $this->closures;
			$this->closures = [];
		}

		$this->ancestors[] = $node;

		return null;
	}

	public function leaveNode(Node $node): ?Node
	{
		array_pop($this->ancestors);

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

	/**
	 * Marks closures that are handed to a function as callbacks to run later, such as
	 * the callback of add_action(), so the scope that registers one isn't taken to run it.
	 */
	private function tagRegisteredCallbacks(FuncCall $call): void
	{
		if (! $call->name instanceof Name || $call->isFirstClassCallable()) {
			return;
		}

		$name = $call->name->toLowerString();
		foreach ($call->getArgs() as $arg) {
			if (in_array($name, self::CALLBACK_REGISTRATION_FUNCTIONS, true)) {
				$this->tagClosures($arg->value, false);
			} elseif (in_array($name, self::CALLBACK_ARRAY_FUNCTIONS, true)) {
				$this->tagClosures($arg->value, true);
			}
		}
	}

	private function tagClosures(Expr $expr, bool $inArrays): void
	{
		if ($expr instanceof Closure || $expr instanceof ArrowFunction) {
			$expr->setAttribute(self::CALLBACK_ATTRIBUTE, true);
		} elseif ($inArrays && $expr instanceof Array_) {
			foreach ($expr->items as $item) {
				$this->tagClosures($item->value, true);
			}
		}
	}

	/**
	 * The names of the functions called in the conditions that guard a call: an `if`
	 * around it, or an earlier `if` in the same function or closure whose body ends by
	 * leaving, such as `if ( ! current_user_can( 'x' ) ) { return; }`.
	 *
	 * @return list<Name>
	 */
	private function guardFunctions(FuncCall $call): array
	{
		$conditions = [];
		$child = $call;
		for ($i = count($this->ancestors) - 1; $i >= 0; --$i) {
			$parent = $this->ancestors[$i];
			if (($parent instanceof If_ || $parent instanceof ElseIf_) && in_array($child, $parent->stmts, true)) {
				$conditions[] = $parent->cond;
			}

			foreach ($parent->getSubNodeNames() as $name) {
				$siblings = $parent->$name;
				if (! is_array($siblings)) {
					continue;
				}

				$position = array_search($child, $siblings, true);
				if ($position === false) {
					continue;
				}

				foreach (array_slice($siblings, 0, (int) $position) as $earlier) {
					if ($earlier instanceof If_ && $earlier->elseifs === [] && $earlier->else === null && self::leaves($earlier->stmts)) {
						$conditions[] = $earlier->cond;
					}
				}
			}

			if ($parent instanceof FunctionLike) {
				break;
			}

			$child = $parent;
		}

		$names = [];
		foreach ($conditions as $condition) {
			foreach ((new NodeFinder())->findInstanceOf($condition, FuncCall::class) as $called) {
				if ($called->name instanceof Name) {
					$names[] = $called->name;
				}
			}
		}

		return $names;
	}

	/**
	 * Whether a block ends by returning, exiting, throwing or calling wp_die() or
	 * wp_send_json_error().
	 *
	 * @param array<Node\Stmt> $stmts
	 */
	private static function leaves(array $stmts): bool
	{
		$last = end($stmts);
		if ($last instanceof Return_) {
			return true;
		}

		if (! $last instanceof Expression) {
			return false;
		}

		$expr = $last->expr;
		if ($expr instanceof Exit_ || $expr instanceof Throw_) {
			return true;
		}

		return $expr instanceof FuncCall && $expr->name instanceof Name && in_array($expr->name->toLowerString(), ['wp_die', 'wp_send_json_error'], true);
	}
}
