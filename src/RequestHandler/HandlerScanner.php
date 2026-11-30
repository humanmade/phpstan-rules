<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

use PHPStan\Node\CollectedDataNode;

/**
 * Joins hook registrations, handler definitions and the call graph, and returns the
 * request handlers that were fully analysed, with the facts their code reaches.
 *
 * A handler is left out when its code isn't analysed, when a call near it is unknown,
 * when its hook has a public `nopriv` twin, or when a handler on a public hook can
 * reach it. A capability or nonce check made directly in the function, method or
 * closure that registers the handler counts as the handler's own.
 *
 * @phpstan-import-type HookRegistration from HookRegistrationCollector
 * @phpstan-import-type CallRecord from CallGraphCollector
 * @phpstan-type ScannedHandler array{site: string, file: string, line: int, hook: string, handler: string, kind: RequestHandlerConfig::HOOK_*, facts: array<string, true>}
 */
final class HandlerScanner
{
	public function __construct(
		private RequestHandlerConfig $config,
	) {
	}

	/**
	 * A trait method that registers a hook gives one record per using class, all with the
 * same site. The rules report a site once, if any of its records lacks the check.
 *
 * @return list<ScannedHandler>
	 */
	public function scan(CollectedDataNode $data): array
	{
		$graph = new CallGraph();
		foreach ([FunctionDefinitionCollector::class, MethodDefinitionCollector::class] as $collector) {
			foreach ($data->get($collector) as $definitions) {
				foreach ($definitions as $definition) {
					$graph->addDefinition($definition['id'], $definition['parents']);
				}
			}
		}

		foreach ([CallGraphCollector::class, RequestInputCollector::class] as $collector) {
			foreach ($data->get($collector) as $records) {
				foreach ($records as $record) {
					$graph->addCall($record['caller'], $record['closures'], $record['registered'], $record['callees'], $record['facts'], $record['unknown']);
				}
			}
		}

		$publicHooks = [];
		$publicRoots = [];
		$registrations = [];
		foreach ($data->get(HookRegistrationCollector::class) as $records) {
			foreach ($records as $registration) {
				$handler = $registration['handler'];
				if ($handler !== null && str_starts_with($handler['id'], 'c:')) {
					$graph->addDefinition($handler['id']);
				}

				$hook = $registration['hooks'][0];
				if (count($registration['hooks']) > 1 || $this->config->isPublicHook($hook)) {
					foreach ($registration['hooks'] as $publicHook) {
						$publicHooks[$publicHook] = true;
					}

					if ($handler !== null) {
						$publicRoots[] = $handler['id'];
					}

					continue;
				}

				if ($handler !== null) {
					$registrations[] = [$registration, $handler];
				}
			}
		}

		$publiclyReachable = $graph->reachableFrom($publicRoots);

		$scanned = [];
		foreach ($registrations as [$registration, $handler]) {
			$hook = $registration['hooks'][0];
			$kind = $this->config->hookKind($hook);
			$twin = $this->config->publicTwin($hook);
			if ($kind === null || isset($publiclyReachable[$handler['id']]) || ($twin !== null && isset($publicHooks[$twin]))) {
				continue;
			}

			$reach = $graph->reach($handler['id']);
			if ($reach === null || $reach['unknown']) {
				continue;
			}

			$gate = $registration['scope'] === null ? [] : array_intersect_key($graph->directFacts($registration['scope']), [CallGraph::CAPABILITY => true, CallGraph::NONCE => true]);

			$scanned[] = [
				'site' => $registration['file'] . ':' . $registration['position'] . ':' . $hook,
				'file' => $registration['file'],
				'line' => $registration['line'],
				'hook' => $hook,
				'handler' => $handler['label'],
				'kind' => $kind,
				'facts' => $reach['facts'] + $gate,
			];
		}

		return $scanned;
	}
}
