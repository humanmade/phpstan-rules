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
 * The handler is null when the callback can't be resolved. The scope is the
 * function, method or closure the registration is written in.
 *
 * @phpstan-import-type Handler from CallbackResolver
 * @phpstan-type HookRegistration array{hooks: non-empty-list<string>, handler: Handler|null, scope: string, file: string, line: int, position: int}
 * @implements Collector<FuncCall, HookRegistration>
 */
final class HookRegistrationCollector implements Collector
{
	public function __construct(
		private ReflectionProvider $reflectionProvider,
		private RequestHandlerConfig $config,
		private CallbackResolver $callbackResolver,
		private CallAnalyser $analyser,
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

		$record = ['hooks' => $hooks, 'handler' => null, 'scope' => $this->registeringScope($node, $scope), 'file' => CallAnalyser::scopeFile($scope), 'line' => $node->getStartLine(), 'position' => $node->getStartFilePos()];
		$record['handler'] = $this->callbackResolver->resolve($args[1]->value, $scope);

		return $record;
	}

	/**
	 * The id of the closure, function or method the registration is written in, or of
	 * the file for top-level code.
	 */
	private function registeringScope(FuncCall $node, Scope $scope): string
	{
		$closures = CallAnalyser::enclosingClosures($node, $scope);

		return $closures === [] ? ($this->analyser->callerId($scope) ?? CallAnalyser::fileScopeId($scope)) : $closures[array_key_last($closures)];
	}
}
