<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\InFunctionNode;

/**
 * Records the id of every analysed named function.
 *
 * @implements Collector<InFunctionNode, string>
 */
final class FunctionDefinitionCollector implements Collector
{
	public function getNodeType(): string
	{
		return InFunctionNode::class;
	}

	public function processNode(Node $node, Scope $scope): string
	{
		return 'f:' . strtolower($node->getFunctionReflection()->getName());
	}
}
