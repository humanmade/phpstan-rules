<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Include_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;

/**
 * Records, for each function, method or constructor call and each include inside a
 * function, method or closure, the callees it may run and the facts it establishes.
 *
 * @phpstan-type CallRecord array{caller: string|null, closures: list<string>, registered: list<string>, callees: list<string>, facts: list<string>, unknown: bool, position: int}
 * @implements Collector<Expr, CallRecord>
 */
final class CallGraphCollector implements Collector
{
	public function __construct(
		private CallAnalyser $analyser,
	) {
	}

	public function getNodeType(): string
	{
		return Expr::class;
	}

	public function processNode(Node $node, Scope $scope): ?array
	{
		if (! $node instanceof FuncCall && ! $node instanceof MethodCall && ! $node instanceof NullsafeMethodCall && ! $node instanceof StaticCall && ! $node instanceof New_ && ! $node instanceof Include_) {
			return null;
		}

		$caller = $this->analyser->callerId($scope);
		$closures = CallAnalyser::enclosingClosures($node, $scope);
		$info = $this->analyser->analyse($node, $scope);
		if ($info['callees'] === [] && $info['facts'] === [] && ! $info['unknown']) {
			return null;
		}

		if ($caller === null && $closures === []) {
			// File-level code only matters for the checks that gate a registration.
			if (array_intersect($info['facts'], [CallGraph::CAPABILITY, CallGraph::NONCE]) === []) {
				return null;
			}

			$caller = CallAnalyser::fileScopeId($scope);
		}

		return ['caller' => $caller, 'closures' => $closures, 'registered' => CallAnalyser::registeredClosures($node, $scope), 'position' => $node->getStartFilePos()] + $info;
	}
}
