<?php

declare(strict_types=1);

namespace HM\PHPStan\LocalizeScript;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports a wp_localize_script() object name used for more than one script handle.
 *
 * Each call prints `var <object name> = {...}`, so the last script printed replaces
 * the data every other handle expected.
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
		/** @var array<string, list<array{handle: string, file: string, line: int}>> $byObjectName */
		$byObjectName = [];
		foreach ($node->get(LocalizeScriptCollector::class) as $file => $calls) {
			foreach ($calls as $records) {
				foreach ($records as [$handle, $objectName, $line]) {
					$byObjectName[$objectName][] = ['handle' => $handle, 'file' => $file, 'line' => $line];
				}
			}
		}

		$errors = [];
		foreach ($byObjectName as $objectName => $calls) {
			$handles = array_unique(array_column($calls, 'handle'));
			if (count($handles) < 2) {
				continue;
			}

			foreach ($calls as $call) {
				$others = array_values(array_diff($handles, [$call['handle']]));
				$errors[] = RuleErrorBuilder::message(sprintf(
					'wp_localize_script() object name "%s" is also used for script handle%s %s. The last script printed replaces the others\' data.',
					$objectName,
					count($others) === 1 ? '' : 's',
					implode(', ', array_map(static fn (string $handle): string => '"' . $handle . '"', $others)),
				))
					->file($call['file'])
					->line($call['line'])
					->identifier('hm.localizeScript.duplicateObjectName')
					->tip('Give each localized script its own object name.')
					->build();
			}
		}

		return $errors;
	}
}
