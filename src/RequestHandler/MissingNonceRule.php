<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports a request handler that writes data but never reaches a nonce check.
 *
 * Handlers on input-write hooks are checked only when they also read request input.
 *
 * @implements Rule<CollectedDataNode>
 */
final class MissingNonceRule implements Rule
{
	public function __construct(
		private HandlerScanner $scanner,
	) {
	}

	public function getNodeType(): string
	{
		return CollectedDataNode::class;
	}

	public function processNode(Node $node, Scope $scope): array
	{
		$failing = [];
		foreach ($this->scanner->scan($node) as $handler) {
			$facts = $handler['facts'];
			if (isset($facts[CallGraph::NONCE]) || ! isset($facts[CallGraph::WRITE])) {
				continue;
			}

			if ($handler['kind'] === RequestHandlerConfig::HOOK_INPUT_WRITE && ! isset($facts[CallGraph::INPUT])) {
				continue;
			}

			$failing[$handler['site']][sprintf('Handler %s for hook "%s" writes data, but never reaches a nonce check.', $handler['handler'], $handler['hook'])] = $handler;
		}

		$errors = [];
		foreach ($failing as $byMessage) {
			ksort($byMessage);
			$message = (string) array_key_first($byMessage);
			$handler = $byMessage[$message];
			$errors[$handler['file'] . ':' . $handler['line'] . ':' . $message] = RuleErrorBuilder::message($message)
				->file($handler['file'])
				->line($handler['line'])
				->identifier('hm.requestHandler.missingNonce')
				->tip('Check wp_verify_nonce() in the handler or a function it calls. Add your own check helpers to parameters.hmPhpstan.requestHandlers.nonceChecks.')
				->build();
		}

		return array_values($errors);
	}
}
