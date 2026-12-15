<?php

declare(strict_types=1);

namespace HM\PHPStan\Tests\Standalone;

use PHPUnit\Framework\TestCase;

/**
 * Runs PHPStan in its own process with only this package's extension.neon, as a project
 * without phpstan/extension-installer or szepeviktor/phpstan-wordpress would. The package
 * is copied into a vendor directory next to the WordPress stubs, as Composer installs it.
 */
final class StandaloneTest extends TestCase
{
	private string $tmp = '';

	protected function tearDown(): void
	{
		if ($this->tmp !== '') {
			self::removeDirectory($this->tmp);
		}
	}

	public function testRulesFindHandlersWithOnlyThisExtension(): void
	{
		self::assertSame(['hm.requestHandler.missingCapability'], $this->analyse([]));
	}

	public function testProjectBootstrapThatDeclaresWordPressFunctionsStillRuns(): void
	{
		$this->tmp = sys_get_temp_dir() . '/hm-phpstan-standalone-' . bin2hex(random_bytes(4));
		mkdir($this->tmp);
		$bootstrap = $this->tmp . '/wordpress.php';
		file_put_contents($bootstrap, "<?php\nfunction add_action( \$hook, \$callback, \$priority = 10, \$args = 1 ) {}\n");

		self::assertSame(['hm.requestHandler.missingCapability'], $this->analyse([$bootstrap]));
	}

	/**
	 * @param list<string> $bootstrapFiles
	 * @return list<string> Identifiers of the errors PHPStan reported.
	 */
	private function analyse(array $bootstrapFiles): array
	{
		$root = dirname(__DIR__, 2);
		if ($this->tmp === '') {
			$this->tmp = sys_get_temp_dir() . '/hm-phpstan-standalone-' . bin2hex(random_bytes(4));
		}
		$package = $this->tmp . '/vendor/humanmade/phpstan-rules';
		mkdir($package, 0777, true);
		mkdir($this->tmp . '/vendor/php-stubs');
		copy($root . '/extension.neon', $package . '/extension.neon');
		copy($root . '/rules.neon', $package . '/rules.neon');
		symlink($root . '/vendor/php-stubs/wordpress-stubs', $this->tmp . '/vendor/php-stubs/wordpress-stubs');

		$config = $this->tmp . '/phpstan.neon';
		file_put_contents($config, implode("\n", [
			'includes:',
			"\t- " . $package . '/extension.neon',
			'parameters:',
			"\tcustomRulesetUsed: true",
			"\tpaths:",
			"\t\t- " . __DIR__ . '/data',
			"\ttmpDir: " . $this->tmp . '/cache',
			...($bootstrapFiles === [] ? [] : ["\tbootstrapFiles:"]),
			...array_map(static fn (string $file): string => "\t\t- " . $file, $bootstrapFiles),
			'',
		]));

		$command = [PHP_BINARY, $root . '/vendor/bin/phpstan', 'analyse', '-c', $config, '--error-format=json', '--no-progress', '--memory-limit=1G'];
		$stderr = $this->tmp . '/stderr.txt';
		$process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['file', $stderr, 'w']], $pipes, $root);
		self::assertIsResource($process);
		$output = (string) stream_get_contents($pipes[1]);
		proc_close($process);

		/** @var array{files?: array<string, array{messages: list<array{identifier?: string}>}>}|null $result */
		$result = json_decode($output, true);
		self::assertIsArray($result, $output . (string) file_get_contents($stderr));

		$identifiers = [];
		foreach ($result['files'] ?? [] as $file) {
			foreach ($file['messages'] as $message) {
				$identifiers[] = $message['identifier'] ?? '';
			}
		}

		return $identifiers;
	}

	private static function removeDirectory(string $dir): void
	{
		/** @var \RecursiveIteratorIterator<\RecursiveDirectoryIterator> $items */
		$items = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
			\RecursiveIteratorIterator::CHILD_FIRST,
		);
		foreach ($items as $item) {
			/** @var \SplFileInfo $item */
			$item->isDir() && ! $item->isLink() ? rmdir($item->getPathname()) : unlink($item->getPathname());
		}
		rmdir($dir);
	}
}
