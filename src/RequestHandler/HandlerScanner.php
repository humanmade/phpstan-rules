<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use PHPStan\Node\CollectedDataNode;

/**
 * Joins hook registrations, handler definitions and the call graph, and returns the
 * request handlers that were fully analysed, with the facts their code reaches.
 *
 * A handler is left out when its code isn't analysed, when anything it reaches is
 * unknown, or when its hook has a public `nopriv` twin.
 *
 * @phpstan-import-type HookRegistration from HookRegistrationCollector
 * @phpstan-import-type CallRecord from CallGraphCollector
 * @phpstan-type ScannedHandler array{file: string, line: int, hook: string, handler: string, kind: RequestHandlerConfig::HOOK_*, facts: array<string, true>}
 */
final class HandlerScanner
{
	public function __construct(
		private RequestHandlerConfig $config,
	) {
	}

	/**
	 * @return list<ScannedHandler>
	 */
	public function scan(CollectedDataNode $data): array
	{
		$graph = new CallGraph();
		foreach ([FunctionDefinitionCollector::class, MethodDefinitionCollector::class] as $collector) {
			foreach ($data->get($collector) as $definitions) {
				foreach ($definitions as $id) {
					$graph->addDefinition($id);
				}
			}
		}

		foreach ([CallGraphCollector::class, RequestInputCollector::class] as $collector) {
			foreach ($data->get($collector) as $records) {
				foreach ($records as $record) {
					$graph->addRecord($record['caller'], $record['callees'], $record['facts'], $record['unknown']);
				}
			}
		}

		$publicHooks = [];
		$registrations = [];
		foreach ($data->get(HookRegistrationCollector::class) as $file => $records) {
			foreach ($records as $registration) {
				if ($this->config->isPublicHook($registration['hook'])) {
					$publicHooks[$registration['hook']] = true;
					continue;
				}

				$handler = $registration['handler'];
				if ($handler === null) {
					continue;
				}

				if ($registration['closure'] !== null) {
					$graph->addDefinition($handler['id']);
					$graph->addRecord($handler['id'], $registration['closure']['callees'], $registration['closure']['facts'], $registration['closure']['unknown']);
				}

				$registrations[] = [$file, $registration, $handler];
			}
		}

		$scanned = [];
		foreach ($registrations as [$file, $registration, $handler]) {
			$kind = $this->config->hookKind($registration['hook']);
			$twin = $this->config->publicTwin($registration['hook']);
			if ($kind === null || ($twin !== null && isset($publicHooks[$twin]))) {
				continue;
			}

			$reach = $graph->reach($handler['id']);
			if ($reach === null || $reach['unknown']) {
				continue;
			}

			$scanned[] = [
				'file' => $file,
				'line' => $registration['line'],
				'hook' => $registration['hook'],
				'handler' => $handler['label'],
				'kind' => $kind,
				'facts' => $reach['facts'],
			];
		}

		return $scanned;
	}
}
