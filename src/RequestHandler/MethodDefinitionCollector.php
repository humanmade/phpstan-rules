<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\InClassMethodNode;

/**
 * Records the id of every analysed method that has a body, with the names of the
 * classes and interfaces its class extends or implements.
 *
 * @phpstan-import-type Definition from FunctionDefinitionCollector
 * @implements Collector<InClassMethodNode, Definition>
 */
final class MethodDefinitionCollector implements Collector
{
	public function getNodeType(): string
	{
		return InClassMethodNode::class;
	}

	public function processNode(Node $node, Scope $scope): ?array
	{
		if ($node->getOriginalNode()->stmts === null) {
			return null;
		}

		$class = $node->getClassReflection();
		$parents = [];
		foreach ($class->getAncestors() as $ancestor) {
			if ($ancestor->getName() !== $class->getName()) {
				$parents[] = strtolower($ancestor->getName());
			}
		}

		return [
			'id' => CallAnalyser::methodId($class->getName(), $node->getMethodReflection()->getName()),
			'parents' => $parents,
		];
	}
}
