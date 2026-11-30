<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ReflectionProvider;

/**
 * Works out what a single call means for the call graph: which analysed code it may
 * run, which facts it establishes, and whether its target can't be determined.
 *
 * Calls to PHP built-ins and WordPress core are known and contribute nothing. Listed
 * check, write and input functions are leaves.
 *
 * @phpstan-type CallInfo array{callees: list<string>, facts: list<string>, unknown: bool}
 */
final class CallAnalyser
{
	private const WPDB_WRITE_METHODS = ['insert', 'update', 'delete', 'replace', 'query'];
	private const REQUEST_VARIABLES = ['_POST', '_GET', '_REQUEST', '_FILES'];
	private const INPUT_FUNCTIONS = ['filter_input', 'filter_input_array'];
	private const DISPATCH_FUNCTIONS = ['call_user_func', 'call_user_func_array'];
	private const STUBS_DIRECTORY = '/php-stubs/wordpress-stubs/';

	public function __construct(
		private ReflectionProvider $reflectionProvider,
		private RequestHandlerConfig $config,
	) {
	}

	/**
	 * The id of the function or method the scope is inside, or null at file level.
	 */
	public function callerId(Scope $scope): ?string
	{
		$function = $scope->getFunction();
		if ($function === null) {
			return null;
		}

		if ($function instanceof MethodReflection) {
			$class = $scope->getClassReflection();

			return $class === null ? null : self::methodId($class->getName(), $function->getName());
		}

		return 'f:' . strtolower($function->getName());
	}

	public static function isRequestVariable(Variable $variable): bool
	{
		return is_string($variable->name) && in_array($variable->name, self::REQUEST_VARIABLES, true);
	}

	public static function methodId(string $class, string $method): string
	{
		return 'm:' . strtolower($class) . '::' . strtolower($method);
	}

	/**
	 * @param bool $inClosure True when the call sits in the body of an inline closure and
	 *                        `$scope` is the scope around the closure, so variables inside
	 *                        the closure can't be typed.
	 * @return CallInfo
	 */
	public function analyse(Node $call, Scope $scope, bool $inClosure = false): array
	{
		if ($call instanceof FuncCall) {
			return $this->analyseFunction($call, $scope);
		}

		if ($call instanceof MethodCall || $call instanceof NullsafeMethodCall) {
			return $inClosure ? $this->analyseClosureMethod($call, $scope) : $this->analyseMethod($call, $scope);
		}

		if ($call instanceof StaticCall) {
			return $this->analyseStatic($call, $scope);
		}

		return self::none();
	}

	/**
	 * @return CallInfo
	 */
	private function analyseFunction(FuncCall $call, Scope $scope): array
	{
		if (! $call->name instanceof Name) {
			return self::unknown();
		}

		$resolved = $this->reflectionProvider->resolveFunctionName($call->name, $scope);
		if ($resolved === null) {
			return self::unknown();
		}

		$key = strtolower(ltrim($resolved, '\\'));
		$facts = $this->factsFor([$key]);
		if (in_array($key, self::INPUT_FUNCTIONS, true) || $this->readsPhpInput($key, $call, $scope)) {
			$facts[] = CallGraph::INPUT;
		}

		if (in_array($key, self::DISPATCH_FUNCTIONS, true)) {
			return ['callees' => [], 'facts' => $facts, 'unknown' => true];
		}

		if ($facts !== []) {
			return ['callees' => [], 'facts' => $facts, 'unknown' => false];
		}

		$function = $this->reflectionProvider->getFunction($call->name, $scope);
		if ($function->isBuiltin() || self::isWordPressStub($function->getFileName())) {
			return self::none();
		}

		return ['callees' => ['f:' . $key], 'facts' => [], 'unknown' => false];
	}

	/**
	 * @return CallInfo
	 */
	private function analyseMethod(MethodCall|NullsafeMethodCall $call, Scope $scope): array
	{
		if (! $call->name instanceof Identifier) {
			return self::unknown();
		}

		$classNames = $scope->getType($call->var)->getObjectClassNames();
		if ($classNames === [] && $call->var instanceof Variable && $call->var->name === 'wpdb') {
			$classNames = ['wpdb'];
		}

		return $this->analyseClasses($classNames, $call->name->toString());
	}

	/**
	 * @return CallInfo
	 */
	private function analyseClosureMethod(MethodCall|NullsafeMethodCall $call, Scope $scope): array
	{
		if (! $call->name instanceof Identifier || ! $call->var instanceof Variable) {
			return self::unknown();
		}

		if ($call->var->name === 'wpdb') {
			return $this->analyseClasses(['wpdb'], $call->name->toString());
		}

		$class = $call->var->name === 'this' ? $scope->getClassReflection() : null;

		return $class === null ? self::unknown() : $this->analyseClasses([$class->getName()], $call->name->toString());
	}

	/**
	 * @return CallInfo
	 */
	private function analyseStatic(StaticCall $call, Scope $scope): array
	{
		if (! $call->class instanceof Name || ! $call->name instanceof Identifier) {
			return self::unknown();
		}

		return $this->analyseClasses([$scope->resolveName($call->class)], $call->name->toString());
	}

	/**
	 * @param list<string> $classNames
	 * @return CallInfo
	 */
	private function analyseClasses(array $classNames, string $method): array
	{
		if ($classNames === []) {
			return self::unknown();
		}

		$info = self::none();
		foreach ($classNames as $className) {
			$class = $this->reflectionProvider->hasClass($className) ? $this->reflectionProvider->getClass($className) : null;
			if ($class === null || ! $class->hasNativeMethod($method)) {
				$info['unknown'] = true;
				continue;
			}

			$declaring = $class->getNativeMethod($method)->getDeclaringClass();
			$facts = $this->factsFor([
				strtolower($class->getName()) . '::' . strtolower($method),
				strtolower($declaring->getName()) . '::' . strtolower($method),
			]);
			if ($class->is('wpdb') && in_array(strtolower($method), self::WPDB_WRITE_METHODS, true)) {
				$facts[] = CallGraph::WRITE;
			}

			if ($facts !== []) {
				$info['facts'] = array_merge($info['facts'], $facts);
			} elseif (! $declaring->isBuiltin() && ! self::isWordPressStub($declaring->getFileName())) {
				$info['callees'][] = self::methodId($declaring->getName(), $method);
			}
		}

		$info['facts'] = array_values(array_unique($info['facts']));
		$info['callees'] = array_values(array_unique($info['callees']));

		return $info;
	}

	/**
	 * @param list<string> $keys
	 * @return list<string>
	 */
	private function factsFor(array $keys): array
	{
		$facts = [];
		foreach ($keys as $key) {
			if ($this->config->isCapabilityCheck($key)) {
				$facts[CallGraph::CAPABILITY] = CallGraph::CAPABILITY;
			}

			if ($this->config->isNonceCheck($key)) {
				$facts[CallGraph::NONCE] = CallGraph::NONCE;
			}

			if ($this->config->isWriteFunction($key)) {
				$facts[CallGraph::WRITE] = CallGraph::WRITE;
			}
		}

		return array_values($facts);
	}

	private function readsPhpInput(string $key, FuncCall $call, Scope $scope): bool
	{
		if ($key !== 'file_get_contents' || $call->isFirstClassCallable()) {
			return false;
		}

		$args = $call->getArgs();
		if ($args === []) {
			return false;
		}

		foreach ($scope->getType($args[0]->value)->getConstantStrings() as $string) {
			if ($string->getValue() === 'php://input') {
				return true;
			}
		}

		return false;
	}

	private static function isWordPressStub(string|false|null $file): bool
	{
		return is_string($file) && str_contains(str_replace('\\', '/', $file), self::STUBS_DIRECTORY);
	}

	/**
	 * @return CallInfo
	 */
	private static function none(): array
	{
		return ['callees' => [], 'facts' => [], 'unknown' => false];
	}

	/**
	 * @return CallInfo
	 */
	private static function unknown(): array
	{
		return ['callees' => [], 'facts' => [], 'unknown' => true];
	}
}
