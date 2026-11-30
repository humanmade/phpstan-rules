<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Reflection\ReflectionProvider;

/**
 * Records add_action() and add_filter() calls whose hook name is a known string and is
 * either a request handler hook or a public hook.
 *
 * The handler is null when the callback can't be resolved.
 *
 * @phpstan-import-type Handler from CallbackResolver
 * @phpstan-type HookRegistration array{hook: string, handler: Handler|null, file: string, line: int}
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
		if (! $node->name instanceof Name || $node->isFirstClassCallable()) {
			return null;
		}

		$function = $this->reflectionProvider->resolveFunctionName($node->name, $scope);
		if ($function === null || ! in_array(strtolower($function), ['add_action', 'add_filter'], true)) {
			return null;
		}

		$args = $node->getArgs();
		if (count($args) < 2) {
			return null;
		}

		$hooks = $scope->getType($args[0]->value)->getConstantStrings();
		if (count($hooks) !== 1) {
			return null;
		}

		$hook = $hooks[0]->getValue();
		$record = ['hook' => $hook, 'handler' => null, 'file' => CallAnalyser::scopeFile($scope), 'line' => $node->getStartLine()];
		if (! $this->config->isPublicHook($hook) && $this->config->hookKind($hook) === null) {
			return null;
		}

		$record['handler'] = $this->callbackResolver->resolve($args[1]->value, $scope);

		return $record;
	}
}
