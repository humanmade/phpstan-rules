<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports a request handler that never reaches a capability check.
 *
 * Handlers on always-capability hooks are checked unconditionally. Handlers on input-write
 * hooks are checked only when they read request input and write data.
 *
 * @implements Rule<CollectedDataNode>
 */
final class MissingCapabilityRule implements Rule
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
			if (isset($facts[CallGraph::CAPABILITY])) {
				continue;
			}

			if ($handler['kind'] === RequestHandlerConfig::HOOK_ALWAYS_CAPABILITY) {
				$message = 'Handler %s for hook "%s" never reaches a capability check, so any logged-in user can run it.';
			} elseif (isset($facts[CallGraph::INPUT], $facts[CallGraph::WRITE])) {
				$message = 'Handler %s for hook "%s" reads request input and writes data, but never reaches a capability check.';
			} else {
				continue;
			}

			$failing[$handler['site']][sprintf($message, $handler['handler'], $handler['hook'])] = $handler;
		}

		$errors = [];
		foreach ($failing as $byMessage) {
			ksort($byMessage);
			$message = (string) array_key_first($byMessage);
			$handler = $byMessage[$message];
			$errors[$handler['file'] . ':' . $handler['line'] . ':' . $message] = RuleErrorBuilder::message($message)
				->file($handler['file'])
				->line($handler['line'])
				->identifier('hm.requestHandler.missingCapability')
				->tip('Check current_user_can() in the handler or a function it calls. Add your own check helpers to parameters.hmPhpstan.requestHandlers.capabilityChecks.')
				->build();
		}

		return array_values($errors);
	}
}
