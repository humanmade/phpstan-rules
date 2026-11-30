<?php

declare(strict_types=1);

namespace HM\PHPStan\RestRoute;

use HM\PHPStan\CallArguments;
use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Constant\ConstantArrayType;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\Type;

/**
 * Checks the permission_callback of each endpoint passed to register_rest_route().
 *
 * Reports an endpoint with no permission_callback, and a write endpoint whose
 * permission_callback always returns true. Endpoints whose arguments are not
 * fully known are skipped.
 *
 * @implements Rule<FuncCall>
 */
final class PermissionCallbackRule implements Rule
{
	private const WRITE_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

	public function __construct(
		private ReflectionProvider $reflectionProvider,
	) {
	}

	public function getNodeType(): string
	{
		return FuncCall::class;
	}

	public function processNode(Node $node, Scope $scope): array
	{
		if (! $node->name instanceof Name) {
			return [];
		}

		$function = $this->reflectionProvider->resolveFunctionName($node->name, $scope);
		if ($function === null || strtolower($function) !== 'register_rest_route') {
			return [];
		}

		$args = CallArguments::ofFunction($node, $scope, $this->reflectionProvider);
		if ($args === null || count($args) < 3) {
			return [];
		}

		$options = $scope->getType($args[2]->value)->getConstantArrays();
		if (count($options) !== 1) {
			return [];
		}

		$route = $this->describeRoute($scope->getType($args[0]->value), $scope->getType($args[1]->value));

		$errors = [];
		foreach ($this->endpoints($options[0]) as $endpoint) {
			$error = $this->checkEndpoint($endpoint, $route, $scope);
			if ($error !== null) {
				$errors[] = $error;
			}
		}

		return $errors;
	}

	/**
	 * Splits route options into endpoints the way WP_REST_Server does.
	 *
	 * @return list<ConstantArrayType>
	 */
	private function endpoints(ConstantArrayType $options): array
	{
		if ($this->hasKey($options, 'callback')) {
			return [$options];
		}

		$endpoints = [];
		foreach ($options->getKeyTypes() as $i => $keyType) {
			if (! $keyType->isInteger()->yes()) {
				continue;
			}

			$endpoint = $options->getValueTypes()[$i]->getConstantArrays();
			if (count($endpoint) === 1) {
				$endpoints[] = $endpoint[0];
			}
		}

		return $endpoints;
	}

	private function checkEndpoint(ConstantArrayType $endpoint, string $route, Scope $scope): ?IdentifierRuleError
	{
		if (! $this->hasKey($endpoint, 'callback')) {
			return null;
		}

		if (! $this->hasKey($endpoint, 'permission_callback')) {
			if ($this->hasOptionalKey($endpoint, 'permission_callback')) {
				return null;
			}

			return RuleErrorBuilder::message(sprintf(
				'REST route "%s" has no permission_callback, so WordPress lets anyone call it.',
				$route,
			))
				->identifier('hm.restRoute.missingPermissionCallback')
				->tip('Use \'__return_true\' if the route is public on purpose.')
				->build();
		}

		$writeMethods = $this->writeMethods($endpoint);
		if ($writeMethods === []) {
			return null;
		}

		$permission = $endpoint->getOffsetValueType(new ConstantStringType('permission_callback'));
		if (! $this->alwaysReturnsTrue($permission, $scope)) {
			return null;
		}

		return RuleErrorBuilder::message(sprintf(
			'REST route "%s" accepts %s, but its permission_callback always returns true, so anyone can call it.',
			$route,
			implode(', ', $writeMethods),
		))
			->identifier('hm.restRoute.publicWrite')
			->tip('If the route is public on purpose, ignore this line and say how the route is protected.')
			->build();
	}

	/**
	 * Returns the write methods an endpoint accepts, or an empty list when it accepts none or they are unknown.
	 *
	 * @return list<string>
	 */
	private function writeMethods(ConstantArrayType $endpoint): array
	{
		if (! $this->hasKey($endpoint, 'methods')) {
			return [];
		}

		$type = $endpoint->getOffsetValueType(new ConstantStringType('methods'));

		$methods = [];
		$strings = $type->getConstantStrings();
		if ($strings !== []) {
			foreach ($strings as $string) {
				$methods = [...$methods, ...explode(',', $string->getValue())];
			}
		} else {
			$arrays = $type->getConstantArrays();
			if (count($arrays) !== 1) {
				return [];
			}

			foreach ($arrays[0]->getValueTypes() as $valueType) {
				$values = $valueType->getConstantStrings();
				if (count($values) !== 1) {
					return [];
				}

				$methods[] = $values[0]->getValue();
			}
		}

		$methods = array_map(static fn (string $method): string => strtoupper(trim($method)), $methods);

		return array_values(array_intersect(self::WRITE_METHODS, $methods));
	}

	private function alwaysReturnsTrue(Type $callback, Scope $scope): bool
	{
		if (! $callback->isCallable()->yes()) {
			return false;
		}

		foreach ($callback->getCallableParametersAcceptors($scope) as $acceptor) {
			if (! $acceptor->getReturnType()->isTrue()->yes()) {
				return false;
			}
		}

		return true;
	}

	private function hasKey(ConstantArrayType $array, string $key): bool
	{
		return $array->hasOffsetValueType(new ConstantStringType($key))->yes();
	}

	private function hasOptionalKey(ConstantArrayType $array, string $key): bool
	{
		return $array->hasOffsetValueType(new ConstantStringType($key))->maybe();
	}

	private function describeRoute(Type $namespace, Type $route): string
	{
		$namespaces = $namespace->getConstantStrings();
		$routes = $route->getConstantStrings();
		if (count($namespaces) !== 1 || count($routes) !== 1) {
			return '(dynamic)';
		}

		return trim($namespaces[0]->getValue(), '/') . '/' . ltrim($routes[0]->getValue(), '/');
	}
}
