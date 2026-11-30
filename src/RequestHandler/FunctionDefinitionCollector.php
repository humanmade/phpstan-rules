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
 * @phpstan-type Definition array{id: string, parents: list<string>}
 * @implements Collector<InFunctionNode, Definition>
 */
final class FunctionDefinitionCollector implements Collector
{
	public function getNodeType(): string
	{
		return InFunctionNode::class;
	}

	public function processNode(Node $node, Scope $scope): array
	{
		return ['id' => 'f:' . strtolower($node->getFunctionReflection()->getName()), 'parents' => []];
	}
}
