<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor;
use PhpParser\NodeVisitorAbstract;
use PHPStan\Analyser\Scope;

/**
 * Collects the facts and callees of an inline closure or arrow function from its body.
 *
 * Nested closures, arrow functions and class declarations are not entered.
 *
 * @phpstan-import-type CallInfo from CallAnalyser
 */
final class ClosureAnalyser
{
	public function __construct(
		private CallAnalyser $analyser,
	) {
	}

	/**
	 * @param Scope $scope The scope around the closure.
	 * @return CallInfo
	 */
	public function analyse(Closure|ArrowFunction $closure, Scope $scope): array
	{
		$visitor = new class () extends NodeVisitorAbstract {
			/** @var list<Node> */
			public array $found = [];

			public function enterNode(Node $node): ?int
			{
				if ($node instanceof Closure || $node instanceof ArrowFunction || $node instanceof ClassLike) {
					return NodeVisitor::DONT_TRAVERSE_CHILDREN;
				}

				if (
					$node instanceof FuncCall
					|| $node instanceof MethodCall
					|| $node instanceof NullsafeMethodCall
					|| $node instanceof StaticCall
					|| $node instanceof Variable
				) {
					$this->found[] = $node;
				}

				return null;
			}
		};

		$traverser = new NodeTraverser($visitor);
		$traverser->traverse($closure instanceof Closure ? $closure->stmts : [$closure->expr]);

		$callees = [];
		$facts = [];
		$unknown = false;
		foreach ($visitor->found as $node) {
			if ($node instanceof Variable) {
				if (CallAnalyser::isRequestVariable($node)) {
					$facts[] = CallGraph::INPUT;
				}

				continue;
			}

			$info = $this->analyser->analyse($node, $scope, true);
			$callees = array_merge($callees, $info['callees']);
			$facts = array_merge($facts, $info['facts']);
			$unknown = $unknown || $info['unknown'];
		}

		return [
			'callees' => array_values(array_unique($callees)),
			'facts' => array_values(array_unique($facts)),
			'unknown' => $unknown,
		];
	}
}
