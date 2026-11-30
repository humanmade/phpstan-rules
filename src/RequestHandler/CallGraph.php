<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

/**
 * Functions, methods and inline closures with the facts found in their bodies and the
 * callees they reach.
 *
 * Node ids are `f:<function>`, `m:<declaring class>::<method>` and `c:<file>:<line>`,
 * all lowercase except the closure file.
 */
final class CallGraph
{
	public const CAPABILITY = 'capability';
	public const NONCE = 'nonce';
	public const WRITE = 'write';
	public const INPUT = 'input';

	/** @var array<string, true> */
	private array $defined = [];

	/** @var array<string, array{callees: array<string, true>, facts: array<string, true>, unknown: bool}> */
	private array $nodes = [];

	public function addDefinition(string $id): void
	{
		$this->defined[$id] = true;
	}

	/**
	 * @param list<string> $callees
	 * @param list<string> $facts
	 */
	public function addRecord(string $id, array $callees, array $facts, bool $unknown): void
	{
		$node = $this->nodes[$id] ?? ['callees' => [], 'facts' => [], 'unknown' => false];
		foreach ($callees as $callee) {
			$node['callees'][$callee] = true;
		}

		foreach ($facts as $fact) {
			$node['facts'][$fact] = true;
		}

		$node['unknown'] = $node['unknown'] || $unknown;
		$this->nodes[$id] = $node;
	}

	/**
	 * Follows calls from a node, once per node.
	 *
	 * @return array{facts: array<string, true>, unknown: bool}|null Null when the start node is not analysed.
	 */
	public function reach(string $start): ?array
	{
		if (! isset($this->defined[$start])) {
			return null;
		}

		$facts = [];
		$unknown = false;
		$visited = [$start => true];
		$queue = [$start];
		while ($queue !== []) {
			$id = array_shift($queue);
			$node = $this->nodes[$id] ?? ['callees' => [], 'facts' => [], 'unknown' => false];
			$facts += $node['facts'];
			$unknown = $unknown || $node['unknown'];

			foreach (array_keys($node['callees']) as $callee) {
				if (! isset($this->defined[$callee])) {
					$unknown = true;
					continue;
				}

				if (! isset($visited[$callee])) {
					$visited[$callee] = true;
					$queue[] = $callee;
				}
			}
		}

		return ['facts' => $facts, 'unknown' => $unknown];
	}
}
