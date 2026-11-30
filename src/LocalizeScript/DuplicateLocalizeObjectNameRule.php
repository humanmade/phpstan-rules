<?php

declare(strict_types=1);

namespace HM\PHPStan\LocalizeScript;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports a wp_localize_script() object name used for more than one script handle by
 * calls within one function, method or closure.
 *
 * Each call prints `var <object name> = {...}`, so the last script printed replaces
 * the data every other handle expected. Calls in different functions usually run on
 * different pages, so they are not compared.
 *
 * @implements Rule<CollectedDataNode>
 */
final class DuplicateLocalizeObjectNameRule implements Rule
{
	public function getNodeType(): string
	{
		return CollectedDataNode::class;
	}

	public function processNode(Node $node, Scope $scope): array
	{
		/** @var array<string, list<array{handle: string, objectName: string, file: string, line: int, call: string}>> $byScope */
		$byScope = [];
		foreach ($node->get(LocalizeScriptCollector::class) as $calls) {
			foreach ($calls as $records) {
				foreach ($records as [$handle, $objectName, $line, $scopeKey, $file, $call]) {
					$byScope[$file . "\0" . $scopeKey . "\0" . $objectName][] = ['handle' => $handle, 'objectName' => $objectName, 'file' => $file, 'line' => $line, 'call' => $call];
				}
			}
		}

		$errors = [];
		foreach ($byScope as $calls) {
			foreach ($calls as $call) {
				$others = [];
				foreach ($calls as $other) {
					if ($other['call'] !== $call['call'] && $other['handle'] !== $call['handle']) {
						$others[$other['handle']] = $other['handle'];
					}
				}

				if ($others === []) {
					continue;
				}

				$others = array_values($others);
				$message = sprintf(
					'wp_localize_script() object name "%s" is also used for script handle%s %s. The last script printed replaces the others\' data.',
					$call['objectName'],
					count($others) === 1 ? '' : 's',
					implode(', ', array_map(static fn (string $handle): string => '"' . $handle . '"', $others)),
				);
				$errors[$call['file'] . ':' . $call['line'] . ':' . $message] = RuleErrorBuilder::message($message)
					->file($call['file'])
					->line($call['line'])
					->identifier('hm.localizeScript.duplicateObjectName')
					->tip('Give each localized script its own object name.')
					->build();
			}
		}

		return array_values($errors);
	}
}
