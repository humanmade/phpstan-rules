<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use HM\PHPStan\CallArguments;
use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\Constant\ConstantStringType;

/**
 * Records add_action() and add_filter() calls whose hook name is a known string and is
 * either a request handler hook or a public hook. A name that is one of several known
 * strings is recorded for the public hooks among them only.
 *
 * The handler is null when the callback can't be resolved. The gate lists the
 * capability and nonce checks that guard the registration.
 *
 * @phpstan-import-type Handler from CallbackResolver
 * @phpstan-type HookRegistration array{hooks: non-empty-list<string>, handler: Handler|null, gate: list<string>, file: string, line: int, position: int}
 * @implements Collector<FuncCall, HookRegistration>
 */
final class HookRegistrationCollector implements Collector
{
	public function __construct(
		private ReflectionProvider $reflectionProvider,
		private RequestHandlerConfig $config,
		private CallbackResolver $callbackResolver,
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
		if ($function === null || ! in_array(strtolower($function), ['add_action', 'add_filter'], true)) {
			return null;
		}

		$args = CallArguments::ofFunction($node, $scope, $this->reflectionProvider);
		if ($args === null || count($args) < 2) {
			return null;
		}

		$hooks = array_map(
			static fn (ConstantStringType $hook): string => $hook->getValue(),
			$scope->getType($args[0]->value)->getConstantStrings(),
		);
		if (count($hooks) > 1) {
			$hooks = array_values(array_filter($hooks, fn (string $hook): bool => $this->config->isPublicHook($hook)));
		}

		if ($hooks === [] || (count($hooks) === 1 && ! $this->config->isPublicHook($hooks[0]) && $this->config->hookKind($hooks[0]) === null)) {
			return null;
		}

		$record = ['hooks' => $hooks, 'handler' => null, 'gate' => $this->gate($node, $scope), 'file' => CallAnalyser::scopeFile($scope), 'line' => $node->getStartLine(), 'position' => $node->getStartFilePos()];
		$record['handler'] = $this->callbackResolver->resolve($args[1]->value, $scope);

		return $record;
	}

	/**
	 * The capability and nonce checks among the functions called in conditions that guard
	 * the registration.
	 *
	 * @return list<string>
	 */
	private function gate(FuncCall $node, Scope $scope): array
	{
		$names = $node->getAttribute(EnclosingClosureVisitor::GUARDS_ATTRIBUTE);
		$gate = [];
		foreach (is_array($names) ? $names : [] as $name) {
			$resolved = $name instanceof Name ? $this->reflectionProvider->resolveFunctionName($name, $scope) : null;
			if ($resolved === null) {
				continue;
			}

			$key = strtolower(ltrim($resolved, '\\'));
			if ($this->config->isCapabilityCheck($key)) {
				$gate[CallGraph::CAPABILITY] = CallGraph::CAPABILITY;
			}

			if ($this->config->isNonceCheck($key)) {
				$gate[CallGraph::NONCE] = CallGraph::NONCE;
			}
		}

		return array_values($gate);
	}
}
