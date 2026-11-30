<?php

declare(strict_types=1);

namespace HM\PHPStan\LocalizeScript;

use HM\PHPStan\CallArguments;
use HM\PHPStan\RequestHandler\CallAnalyser;
use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ReflectionProvider;

/**
 * Records each wp_localize_script() call whose handle and object name are known strings,
 * with the function, method or closure it sits in and the file the call is written in. The last entry identifies the call, which
 * has one record per handle when the handle is one of several known strings.
 *
 * @implements Collector<FuncCall, list<array{string, string, int, string, string, string}>>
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

		$args = CallArguments::ofFunction($node, $scope, $this->reflectionProvider);
		if ($args === null || count($args) < 2) {
			return null;
		}

		$handles = $scope->getType($args[0]->value)->getConstantStrings();
		$objectNames = $scope->getType($args[1]->value)->getConstantStrings();

		$scopeKey = $this->scopeKey($node, $scope);
		$file = CallAnalyser::scopeFile($scope);
		$records = [];
		foreach ($handles as $handle) {
			foreach ($objectNames as $objectName) {
				$records[] = [$handle->getValue(), $objectName->getValue(), $node->getStartLine(), $scopeKey, $file, $file . ':' . $node->getStartFilePos()];
			}
		}

		return $records === [] ? null : $records;
	}

	/**
	 * Identifies the innermost closure, function or method around the call, or `file`
	 * for top-level code.
	 */
	private function scopeKey(FuncCall $node, Scope $scope): string
	{
		$closures = CallAnalyser::enclosingClosures($node, $scope);
		if ($closures !== []) {
			return $closures[array_key_last($closures)];
		}

		$function = $scope->getFunction();
		if ($function === null) {
			return 'file';
		}

		$class = $function instanceof MethodReflection ? $scope->getClassReflection() : null;

		return strtolower(($class === null ? 'f:' : $class->getName() . '::') . $function->getName());
	}
}
