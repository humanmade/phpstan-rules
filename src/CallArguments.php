<?php

declare(strict_types=1);

namespace HM\PHPStan;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\ArgumentsNormalizer;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Reflection\ReflectionProvider;

/**
 * Reads the arguments of a function call in parameter order, whether or not the call
 * uses named arguments.
 */
final class CallArguments
{
	/**
	 * @return list<Arg>|null Null when the arguments can't be put in parameter order.
	 */
	public static function ofFunction(FuncCall $call, Scope $scope, ReflectionProvider $reflectionProvider): ?array
	{
		if ($call->isFirstClassCallable()) {
			return null;
		}

		$args = $call->getArgs();
		$plain = true;
		foreach ($args as $arg) {
			$plain = $plain && $arg->name === null && ! $arg->unpack;
		}

		if ($plain) {
			return array_values($args);
		}

		if (! $call->name instanceof Name || ! $reflectionProvider->hasFunction($call->name, $scope)) {
			return null;
		}

		$function = $reflectionProvider->getFunction($call->name, $scope);
		$acceptor = ParametersAcceptorSelector::selectFromArgs($scope, $args, $function->getVariants(), $function->getNamedArgumentsVariants());
		$reordered = ArgumentsNormalizer::reorderFuncArguments($acceptor, $call);

		return $reordered === null ? null : array_values($reordered->getArgs());
	}
}
