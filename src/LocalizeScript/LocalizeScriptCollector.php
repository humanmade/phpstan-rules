<?php

declare(strict_types=1);

namespace HM\PHPStan\LocalizeScript;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Reflection\ReflectionProvider;

/**
 * Records each wp_localize_script() call whose handle and object name are known strings.
 *
 * @implements Collector<FuncCall, list<array{string, string, int}>>
 */
final class LocalizeScriptCollector implements Collector
{
	public function __construct(
		private ReflectionProvider $reflectionProvider,
	) {
	}

	public function getNodeType(): string
	{
		return FuncCall::class;
	}

	public function processNode(Node $node, Scope $scope): ?array
	{
		if (! $node->name instanceof Name) {
			return null;
		}

		$function = $this->reflectionProvider->resolveFunctionName($node->name, $scope);
		if ($function === null || strtolower($function) !== 'wp_localize_script') {
			return null;
		}

		$args = $node->getArgs();
		if (count($args) < 2) {
			return null;
		}

		$handles = $scope->getType($args[0]->value)->getConstantStrings();
		$objectNames = $scope->getType($args[1]->value)->getConstantStrings();

		$records = [];
		foreach ($handles as $handle) {
			foreach ($objectNames as $objectName) {
				$records[] = [$handle->getValue(), $objectName->getValue(), $node->getStartLine()];
			}
		}

		return $records === [] ? null : $records;
	}
}
