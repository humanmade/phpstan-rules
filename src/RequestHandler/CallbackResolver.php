<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\Constant\ConstantIntegerType;
use PHPStan\Type\Type;

/**
 * Turns the callback argument of add_action() or add_filter() into a node id and a label
 * for messages, or null when it can't be resolved to exactly one.
 *
 * @phpstan-type Handler array{id: string, label: string}
 */
final class CallbackResolver
{
	public function __construct(
		private ReflectionProvider $reflectionProvider,
	) {
	}

	/**
	 * @return Handler|null
	 */
	public function resolve(Expr $callback, Scope $scope): ?array
	{
		if ($callback instanceof Closure || $callback instanceof ArrowFunction) {
			return ['id' => CallAnalyser::closureId(CallAnalyser::scopeFile($scope), $callback->getStartFilePos()), 'label' => 'closure'];
		}

		if ($callback instanceof FuncCall && $callback->isFirstClassCallable()) {
			if (! $callback->name instanceof Name) {
				return null;
			}

			$name = $this->reflectionProvider->resolveFunctionName($callback->name, $scope);

			return $name === null ? null : $this->functionHandler($name);
		}

		if ($callback instanceof MethodCall && $callback->isFirstClassCallable()) {
			if (! $callback->name instanceof Identifier) {
				return null;
			}

			return $this->methodHandlerForType($scope->getType($callback->var), $callback->name->toString());
		}

		if ($callback instanceof StaticCall && $callback->isFirstClassCallable()) {
			if (! $callback->class instanceof Name || ! $callback->name instanceof Identifier) {
				return null;
			}

			return $this->methodHandler($scope->resolveName($callback->class), $callback->name->toString());
		}

		return $this->resolveType($scope->getType($callback));
	}

	/**
	 * @return Handler|null
	 */
	private function resolveType(Type $type): ?array
	{
		$strings = $type->getConstantStrings();
		if (count($strings) === 1) {
			$value = ltrim($strings[0]->getValue(), '\\');
			$parts = explode('::', $value);
			if (count($parts) === 2) {
				return $this->methodHandler($parts[0], $parts[1]);
			}

			return $value === '' ? null : $this->functionHandler($value);
		}

		$arrays = $type->getConstantArrays();
		if (count($arrays) !== 1 || ! $arrays[0]->isList()->yes() || count($arrays[0]->getValueTypes()) !== 2) {
			return null;
		}

		$methods = $arrays[0]->getOffsetValueType(new ConstantIntegerType(1))->getConstantStrings();
		if (count($methods) !== 1) {
			return null;
		}

		return $this->methodHandlerForType($arrays[0]->getOffsetValueType(new ConstantIntegerType(0)), $methods[0]->getValue());
	}

	/**
	 * @return Handler|null
	 */
	private function methodHandlerForType(Type $classType, string $method): ?array
	{
		$classNames = $classType->getObjectClassNames();
		if ($classNames === []) {
			$strings = $classType->getConstantStrings();
			$classNames = count($strings) === 1 ? [ltrim($strings[0]->getValue(), '\\')] : [];
		}

		return count($classNames) === 1 ? $this->methodHandler($classNames[0], $method) : null;
	}

	/**
	 * @return Handler|null
	 */
	private function methodHandler(string $className, string $method): ?array
	{
		if (! $this->reflectionProvider->hasClass($className)) {
			return null;
		}

		$class = $this->reflectionProvider->getClass($className);
		if (! $class->hasNativeMethod($method)) {
			return null;
		}

		$native = $class->getNativeMethod($method);
		$declaring = $native->getDeclaringClass()->getName();

		return [
			'id' => CallAnalyser::methodId($declaring, $native->getName()),
			'label' => $declaring . '::' . $native->getName() . '()',
		];
	}

	/**
	 * @return Handler
	 */
	private function functionHandler(string $name): array
	{
		$name = ltrim($name, '\\');

		return ['id' => 'f:' . strtolower($name), 'label' => $name . '()'];
	}
}
