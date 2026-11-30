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
	 * Records a call or input read made inside a function and the closures within it.
	 *
	 * The innermost closure, or the function when there is none, gets everything. Every
	 * outer scope only gets the capability and nonce checks, since a check in a nested
	 * closure may well run for its parent.
	 *
	 * @param list<string> $closures Closure ids, outermost first.
	 * @param list<string> $callees
	 * @param list<string> $facts
	 */
	public function addCall(?string $caller, array $closures, array $callees, array $facts, bool $unknown): void
	{
		if ($closures === []) {
			if ($caller !== null) {
				$this->addRecord($caller, $callees, $facts, $unknown);
			}

			return;
		}

		$checks = array_values(array_intersect($facts, [self::CAPABILITY, self::NONCE]));
		$innermost = array_key_last($closures);
		foreach ($closures as $index => $closure) {
			if ($index === $innermost) {
				$this->addRecord($closure, $callees, $facts, $unknown);
			} else {
				$this->addRecord($closure, [], $checks, false);
			}
		}

		if ($caller !== null) {
			$this->addRecord($caller, [], $checks, false);
		}
	}

	/**
	 * How many calls deep an unknown call still counts: the start node and the
	 * functions it calls directly.
	 */
	public const UNKNOWN_CALL_DEPTH = 1;

	/**
	 * Follows calls from a node, once per node.
	 *
	 * Facts count at any depth. `unknown` is true only when the start node, or a
	 * function it calls directly, makes a call that cannot be followed.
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
		$queue = [[$start, 0]];
		while ($queue !== []) {
			[$id, $depth] = array_shift($queue);
			$node = $this->nodes[$id] ?? ['callees' => [], 'facts' => [], 'unknown' => false];
			$facts += $node['facts'];
			$countsUnknown = $depth <= self::UNKNOWN_CALL_DEPTH;
			$unknown = $unknown || ($countsUnknown && $node['unknown']);

			foreach (array_keys($node['callees']) as $callee) {
				if (! isset($this->defined[$callee])) {
					$unknown = $unknown || $countsUnknown;
					continue;
				}

				if (! isset($visited[$callee])) {
					$visited[$callee] = true;
					$queue[] = [$callee, $depth + 1];
				}
			}
		}

		return ['facts' => $facts, 'unknown' => $unknown];
	}

	/**
	 * Every analysed node reachable from the roots, at any depth and whether or not
	 * calls along the way are unknown. The roots themselves are included.
	 *
	 * @param list<string> $roots
	 * @return array<string, true>
	 */
	public function reachableFrom(array $roots): array
	{
		$visited = [];
		$queue = $roots;
		while ($queue !== []) {
			$id = array_shift($queue);
			if (isset($visited[$id]) || ! isset($this->defined[$id])) {
				continue;
			}

			$visited[$id] = true;
			foreach (array_keys($this->nodes[$id]['callees'] ?? []) as $callee) {
				$queue[] = $callee;
			}
		}

		return $visited;
	}
}
