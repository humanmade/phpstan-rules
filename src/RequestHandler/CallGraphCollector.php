<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use PhpParser\Node;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;

/**
 * Records, for each function and method call inside a named function or method, the
 * callees it may run and the facts it establishes.
 *
 * @phpstan-type CallRecord array{caller: string, callees: list<string>, facts: list<string>, unknown: bool}
 * @implements Collector<CallLike, CallRecord>
 */
final class CallGraphCollector implements Collector
{
	public function __construct(
		private CallAnalyser $analyser,
	) {
	}

	public function getNodeType(): string
	{
		return CallLike::class;
	}

	public function processNode(Node $node, Scope $scope): ?array
	{
		if (! $node instanceof FuncCall && ! $node instanceof MethodCall && ! $node instanceof NullsafeMethodCall && ! $node instanceof StaticCall) {
			return null;
		}

		$caller = $this->analyser->callerId($scope);
		if ($caller === null) {
			return null;
		}

		$info = $this->analyser->analyse($node, $scope);

		// Inside a closure, only capability and nonce checks count towards the enclosing function.
		if ($scope->isInAnonymousFunction()) {
			$info = [
				'callees' => [],
				'facts' => array_values(array_intersect($info['facts'], [CallGraph::CAPABILITY, CallGraph::NONCE])),
				'unknown' => false,
			];
		}
		if ($info['callees'] === [] && $info['facts'] === [] && ! $info['unknown']) {
			return null;
		}

		return ['caller' => $caller] + $info;
	}
}
