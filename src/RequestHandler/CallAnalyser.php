<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use HM\PHPStan\CallArguments;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Include_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\Constant\ConstantStringType;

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
	private const VENDOR_DIRECTORY = '/vendor/';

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

	/**
	 * The id standing for the top level of the file the scope is in.
	 */
	public static function fileScopeId(Scope $scope): string
	{
		return 'file:' . self::scopeFile($scope);
	}

	/**
	 * The ids of the inline closures around the node, outermost first.
	 *
	 * @return list<string>
	 */
	public static function enclosingClosures(Node $node, Scope $scope): array
	{
		return self::closureIds($node->getAttribute(EnclosingClosureVisitor::ATTRIBUTE), $scope);
	}

	/**
	 * The ids of those enclosing closures that are only registered as callbacks.
	 *
	 * @return list<string>
	 */
	public static function registeredClosures(Node $node, Scope $scope): array
	{
		return self::closureIds($node->getAttribute(EnclosingClosureVisitor::REGISTERED_ATTRIBUTE), $scope);
	}

	/**
	 * @return list<string>
	 */
	private static function closureIds(mixed $positions, Scope $scope): array
	{
		if (! is_array($positions)) {
			return [];
		}

		$ids = [];
		foreach ($positions as $position) {
			if (is_int($position)) {
				$ids[] = self::closureId(self::scopeFile($scope), $position);
			}
		}

		return $ids;
	}

	/**
	 * The file the code under analysis is written in, which for a trait method is the
	 * trait's file rather than the file of the class using it.
	 */
	public static function scopeFile(Scope $scope): string
	{
		$trait = $scope->isInTrait() ? $scope->getTraitReflection() : null;
		$file = $trait?->getFileName();

		return is_string($file) ? $file : $scope->getFile();
	}

	public static function closureId(string $file, int $startFilePos): string
	{
		return 'c:' . $file . ':' . $startFilePos;
	}

	public static function isRequestVariable(Variable $variable): bool
	{
		return is_string($variable->name) && in_array($variable->name, self::REQUEST_VARIABLES, true);
	}

	/**
	 * @param string|null $receiver The class the method is called on, for the id that also
	 *                              stands for analysed overrides in that class's subclasses.
	 */
	public static function methodId(string $class, string $method, ?string $receiver = null): string
	{
		return $receiver === null
			? 'm:' . strtolower($class) . '::' . strtolower($method)
			: 'v:' . strtolower($class) . '::' . strtolower($method) . '|' . strtolower($receiver);
	}

	/**
	 * @return CallInfo
	 */
	public function analyse(Node $call, Scope $scope): array
	{
		if ($call instanceof FuncCall) {
			return $this->analyseFunction($call, $scope);
		}

		if ($call instanceof MethodCall || $call instanceof NullsafeMethodCall) {
			return $this->analyseMethod($call, $scope);
		}

		if ($call instanceof StaticCall) {
			return $this->analyseStatic($call, $scope);
		}

		if ($call instanceof New_) {
			return $this->analyseNew($call, $scope);
		}

		if ($call instanceof Include_) {
			return self::startsWithCorePath($call->expr) ? self::none() : self::unknown();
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
		if ($function->isBuiltin() || self::isExternalCode($function->getFileName())) {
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

		$method = $call->name->toString();

		return $this->analyseClasses($classNames, $method, true, strtolower($method) === 'query' && $this->isReadQuery($call, $scope));
	}

	/**
	 * @return CallInfo
	 */
	private function analyseStatic(StaticCall $call, Scope $scope): array
	{
		if (! $call->class instanceof Name || ! $call->name instanceof Identifier) {
			return self::unknown();
		}

		return $this->analyseClasses([$scope->resolveName($call->class)], $call->name->toString(), $call->class->toLowerString() === 'static');
	}

	/**
	 * @return CallInfo
	 */
	private function analyseNew(New_ $call, Scope $scope): array
	{
		if (! $call->class instanceof Name) {
			return self::unknown();
		}

		if ($call->class->toLowerString() === 'static' && $scope->getClassReflection()?->isFinal() !== true) {
			return self::unknown();
		}

		$className = $scope->resolveName($call->class);
		if (! $this->reflectionProvider->hasClass($className)) {
			return self::unknown();
		}

		return $this->reflectionProvider->getClass($className)->hasConstructor()
			? $this->analyseClasses([$className], '__construct')
			: self::none();
	}

	/**
	 * @param list<string> $classNames
	 * @param bool $virtual Whether a subclass may override the method that runs.
	 * @param bool $readQuery Whether the call is a database query that only reads.
	 * @return CallInfo
	 */
	private function analyseClasses(array $classNames, string $method, bool $virtual = false, bool $readQuery = false): array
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

			$native = $class->getNativeMethod($method);
			$declaring = $native->getDeclaringClass();
			$facts = $this->factsFor([
				strtolower($class->getName()) . '::' . strtolower($method),
				strtolower($declaring->getName()) . '::' . strtolower($method),
			]);
			if ($class->is('wpdb') && ! $readQuery && in_array(strtolower($method), self::WPDB_WRITE_METHODS, true)) {
				$facts[] = CallGraph::WRITE;
			}

			if ($facts !== []) {
				$info['facts'] = array_merge($info['facts'], $facts);
			} elseif (! $declaring->isBuiltin() && ! self::isExternalCode($declaring->getFileName())) {
				$overridable = $virtual && ! $class->isFinal() && ! $native->isPrivate() && ! $native->isFinal()->yes();
				$info['callees'][] = self::methodId($declaring->getName(), $method, $overridable ? $class->getName() : null);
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

	/**
	 * Whether the query is a string, or a `prepare()` call on one, that starts with
	 * SELECT, SHOW, DESCRIBE, DESC or EXPLAIN. Only the literal start is read, so a table
	 * name interpolated later in the string is fine.
	 */
	private function isReadQuery(MethodCall|NullsafeMethodCall $call, Scope $scope): bool
	{
		if ($call->isFirstClassCallable() || $call->getArgs() === []) {
			return false;
		}

		$query = $call->getArgs()[0]->value;
		if (($query instanceof MethodCall || $query instanceof NullsafeMethodCall) && $query->name instanceof Identifier && $query->name->toLowerString() === 'prepare' && $this->isWpdb($query->var, $scope)) {
			if ($query->isFirstClassCallable() || $query->getArgs() === []) {
				return false;
			}

			$query = $query->getArgs()[0]->value;
		}

		$beginnings = array_map(static fn (ConstantStringType $string): string => $string->getValue(), $scope->getType($query)->getConstantStrings());
		if ($beginnings === []) {
			$beginning = self::leadingLiteral($query);
			$beginnings = $beginning === null ? [] : [$beginning];
		}

		foreach ($beginnings as $beginning) {
			if (preg_match('~^(?:\s+|/\*.*?\*/|(?:--|#)[^\n]*(?:\n|$))*(?:select|show|describe|desc|explain)\b~is', $beginning) !== 1) {
				return false;
			}
		}

		return $beginnings !== [];
	}

	/**
	 * Whether an include path names a WordPress core file: it starts with WPINC, or with
	 * ABSPATH followed by WPINC or by a literal starting `wp-admin/` or `wp-includes/`.
	 */
	private static function startsWithCorePath(Expr $path): bool
	{
		$rest = null;
		while ($path instanceof Concat) {
			$rest = $path->right;
			$path = $path->left;
			if ($path instanceof Concat) {
				$rest = null;
			}
		}

		if (! $path instanceof ConstFetch) {
			return false;
		}

		$name = $path->name->toString();
		if ($name === 'WPINC') {
			return true;
		}

		if ($name !== 'ABSPATH' || $rest === null) {
			return false;
		}

		if ($rest instanceof ConstFetch) {
			return $rest->name->toString() === 'WPINC';
		}

		$literal = self::leadingLiteral($rest);

		return $literal !== null && (str_starts_with($literal, 'wp-admin/') || str_starts_with($literal, 'wp-includes/'));
	}

	/**
	 * Whether the expression is a wpdb object, or the untyped `$wpdb` variable.
	 */
	private function isWpdb(Expr $expr, Scope $scope): bool
	{
		$classNames = $scope->getType($expr)->getObjectClassNames();
		if ($classNames === []) {
			return $expr instanceof Variable && $expr->name === 'wpdb';
		}

		foreach ($classNames as $className) {
			if ($this->reflectionProvider->hasClass($className) && $this->reflectionProvider->getClass($className)->is('wpdb')) {
				return true;
			}
		}

		return false;
	}

	/**
	 * The literal text a string expression starts with, when it is built from a literal
	 * followed by other parts.
	 */
	private static function leadingLiteral(Expr $expr): ?string
	{
		if ($expr instanceof String_) {
			return $expr->value;
		}

		if ($expr instanceof InterpolatedString) {
			$first = $expr->parts[0] ?? null;

			return $first instanceof InterpolatedStringPart ? $first->value : null;
		}

		return $expr instanceof Concat ? self::leadingLiteral($expr->left) : null;
	}

	private function readsPhpInput(string $key, FuncCall $call, Scope $scope): bool
	{
		if ($key !== 'file_get_contents') {
			return false;
		}

		$args = CallArguments::ofFunction($call, $scope, $this->reflectionProvider);
		if ($args === null || $args === []) {
			return false;
		}

		foreach ($scope->getType($args[0]->value)->getConstantStrings() as $string) {
			if ($string->getValue() === 'php://input') {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether the file belongs to the WordPress stubs or a Composer dependency, whose
	 * code isn't analysed.
	 */
	private static function isExternalCode(string|false|null $file): bool
	{
		if (! is_string($file)) {
			return false;
		}

		$file = str_replace('\\', '/', $file);

		return str_contains($file, self::STUBS_DIRECTORY) || str_contains($file, self::VENDOR_DIRECTORY);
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
