<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\InClassMethodNode;

/**
 * Records the id of every analysed method that has a body.
 *
 * @implements Collector<InClassMethodNode, string>
 */
final class MethodDefinitionCollector implements Collector
{
	public function getNodeType(): string
	{
		return InClassMethodNode::class;
	}

	public function processNode(Node $node, Scope $scope): ?string
	{
		if ($node->getOriginalNode()->stmts === null) {
			return null;
		}

		return CallAnalyser::methodId($node->getClassReflection()->getName(), $node->getMethodReflection()->getName());
	}
}
