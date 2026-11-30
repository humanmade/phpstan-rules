<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

/**
 * Functions, methods and inline closures with the facts found in their bodies and the
 * callees they reach.
 *
 * Node ids are `f:<function>`, `m:<declaring class>::<method>` and `c:<file>:<start file position>`,
 * all lowercase except the closure file. A callee id `v:<class>::<method>|<receiver>`
 * stands for that method, plus the analysed overrides of it in the receiver class and
 * its subclasses. Those overrides only contribute capability and nonce checks, since
 * the call may run any one of them or none.
 */
final class CallGraph
{
	public const CAPABILITY = 'capability';
	public const NONCE = 'nonce';
	public const WRITE = 'write';
	public const INPUT = 'input';

	private const FULL = 'full';
	private const CHECKS_ONLY = 'checks';

	/** @var array<string, true> */
	private array $defined = [];

	/** @var array<string, array<string, true>> */
	private array $overrides = [];

	/** @var array<string, list<array{int, list<string>}>> Capability and nonce checks by scope, with the position of each call. */
	private array $checks = [];

	/** @var array<string, list<string>> */
	private array $parentsOf = [];

	/** @var array<string, array{callees: array<string, true>, checkEdges: array<string, true>, facts: array<string, true>, unknown: bool}> */
	private array $nodes = [];

	/**
	 * @param list<string> $parents Lowercase names of the classes and interfaces a method's class extends or implements.
	 */
	public function addDefinition(string $id, array $parents = []): void
	{
		$this->defined[$id] = true;
		if ($parents === []) {
			return;
		}

		$this->parentsOf[$id] = $parents;
		$method = substr($id, (int) strrpos($id, '::') + 2);
		foreach ($parents as $parent) {
			$this->overrides['m:' . $parent . '::' . $method][$id] = true;
		}
	}

	/**
	 * @param list<string> $callees
	 * @param list<string> $facts
	 */
	public function addRecord(string $id, array $callees, array $facts, bool $unknown): void
	{
		$node = $this->nodes[$id] ?? self::emptyNode();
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
	 * outer scope gets a checks-only edge to the innermost closure: a check in a nested
	 * closure may well run for its parent, but its writes and input reads are not the
	 * parent's.
	 *
	 * A closure that is only registered as a callback, such as one passed to add_action(),
	 * is not run by the scope that registers it, so that scope gets no edge to it.
	 *
	 * @param list<string> $closures Closure ids, outermost first.
	 * @param list<string> $registered The closures among them that are only registered as callbacks.
	 * @param list<string> $callees
	 * @param list<string> $facts
	 * @param int $position Start position of the call in its file.
	 */
	public function addCall(?string $caller, array $closures, array $registered, array $callees, array $facts, bool $unknown, int $position): void
	{
		$checks = array_values(array_intersect($facts, [self::CAPABILITY, self::NONCE]));
		if ($closures === []) {
			if ($caller !== null) {
				$this->addRecord($caller, $callees, $facts, $unknown);
				$this->addCheck($caller, $position, $checks);
			}

			return;
		}

		$innermost = array_pop($closures);
		$this->addDefinition($innermost);
		$this->addRecord($innermost, $callees, $facts, $unknown);
		$this->addCheck($innermost, $position, $checks);

		foreach ($closures as $closure) {
			$this->addDefinition($closure);
		}

		// Walk from the innermost scope outwards; a registered closure cuts off every scope outside it.
		$scopes = $caller === null ? $closures : [$caller, ...$closures];
		$reachable = ! in_array($innermost, $registered, true);
		foreach (array_reverse($scopes) as $id) {
			if (! $reachable) {
				break;
			}

			$node = $this->nodes[$id] ?? self::emptyNode();
			$node['checkEdges'][$innermost] = true;
			$this->nodes[$id] = $node;
			$this->addCheck($id, $position, $checks);
			$reachable = ! in_array($id, $registered, true);
		}
	}

	/**
	 * The capability and nonce checks a scope made directly, or in a closure it runs,
	 * before a position in its file.
	 *
	 * @return array<string, true>
	 */
	public function checksBefore(string $scope, int $position): array
	{
		$kinds = [];
		foreach ($this->checks[$scope] ?? [] as [$checkPosition, $checkKinds]) {
			if ($checkPosition < $position) {
				$kinds += array_fill_keys($checkKinds, true);
			}
		}

		return $kinds;
	}

	/**
	 * @param list<string> $kinds
	 */
	private function addCheck(string $scope, int $position, array $kinds): void
	{
		if ($kinds !== []) {
			$this->checks[$scope][] = [$position, $kinds];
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
	 * A node reached only through a checks-only edge, and everything reached from it,
	 * contributes capability and nonce checks but no writes or input reads. Facts count
	 * at any depth. `unknown` is true only when the start node, or a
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
		$visited = [];
		$queue = [[$start, 0, false]];
		while ($queue !== []) {
			[$id, $depth, $checksOnly] = array_shift($queue);
			if (isset($visited[$id]) && ($visited[$id] === self::FULL || $checksOnly)) {
				continue;
			}

			$visited[$id] = $checksOnly ? self::CHECKS_ONLY : self::FULL;
			$node = $this->nodes[$id] ?? self::emptyNode();
			$facts += $checksOnly ? array_intersect_key($node['facts'], [self::CAPABILITY => true, self::NONCE => true]) : $node['facts'];
			$countsUnknown = $depth <= self::UNKNOWN_CALL_DEPTH;
			$unknown = $unknown || ($countsUnknown && $node['unknown']);

			foreach ([[$node['callees'], $checksOnly], [$node['checkEdges'], true]] as [$edges, $edgeChecksOnly]) {
				foreach (array_keys($edges) as $callee) {
					[$targets, $overrides, $missing] = $this->targets($callee);
					$unknown = $unknown || ($missing && $countsUnknown);
					foreach ($targets as $target) {
						$queue[] = [$target, $depth + 1, $edgeChecksOnly];
					}

					foreach ($overrides as $override) {
						$queue[] = [$override, $depth + 1, true];
					}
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
			$node = $this->nodes[$id] ?? self::emptyNode();
			foreach (array_keys($node['callees'] + $node['checkEdges']) as $callee) {
				array_push($queue, ...$this->targets($callee)[0], ...$this->targets($callee)[1]);
			}
		}

		return $visited;
	}

	/**
	 * The analysed nodes a callee id stands for, the analysed overrides that may run
	 * instead of it, and whether the callee itself isn't analysed.
	 *
	 * @return array{list<string>, list<string>, bool}
	 */
	private function targets(string $callee): array
	{
		if (! str_starts_with($callee, 'v:')) {
			return isset($this->defined[$callee]) ? [[$callee], [], false] : [[], [], true];
		}

		[$declared, $receiver] = explode('|', substr($callee, 2), 2) + [1 => ''];
		$method = 'm:' . $declared;
		$overrides = [];
		foreach (array_keys($this->overrides[$method] ?? []) as $override) {
			$class = substr($override, 2, (int) strrpos($override, '::') - 2);
			if ($class === $receiver || in_array($receiver, $this->parentsOf[$override] ?? [], true)) {
				$overrides[] = $override;
			}
		}

		$defined = isset($this->defined[$method]);

		return [$defined ? [$method] : [], $overrides, ! $defined];
	}

	/**
	 * @return array{callees: array<string, true>, checkEdges: array<string, true>, facts: array<string, true>, unknown: bool}
	 */
	private static function emptyNode(): array
	{
		return ['callees' => [], 'checkEdges' => [], 'facts' => [], 'unknown' => false];
	}
}
