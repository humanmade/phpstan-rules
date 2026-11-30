<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;

/**
 * Records reads of `$_POST`, `$_GET`, `$_REQUEST` and `$_FILES` inside a named function or method.
 *
 * @phpstan-import-type CallRecord from CallGraphCollector
 * @implements Collector<Variable, CallRecord>
 */
final class RequestInputCollector implements Collector
{
	public function __construct(
		private CallAnalyser $analyser,
	) {
	}

	public function getNodeType(): string
	{
		return Variable::class;
	}

	public function processNode(Node $node, Scope $scope): ?array
	{
		if (! CallAnalyser::isRequestVariable($node) || $scope->isInAnonymousFunction()) {
			return null;
		}

		$caller = $this->analyser->callerId($scope);
		if ($caller === null) {
			return null;
		}

		return ['caller' => $caller, 'callees' => [], 'facts' => [CallGraph::INPUT], 'unknown' => false];
	}
}
