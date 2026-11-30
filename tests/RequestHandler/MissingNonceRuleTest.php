<?php

declare(strict_types=1);

namespace HM\PHPStan\Tests\RequestHandler;

use HM\PHPStan\RequestHandler\MissingNonceRule;
use PHPStan\Rules\Rule;

/**
 * @extends RequestHandlerTestCase<MissingNonceRule>
 */
final class MissingNonceRuleTest extends RequestHandlerTestCase
{
	protected function getRule(): Rule
	{
		return new MissingNonceRule($this->createScanner());
	}

	public function testHandlerWithNonceCheck(): void
	{
		$this->assertSame([], $this->errorsFor(['reindex-handler.php']));
		$this->assertSame([], $this->errorsFor(['export-controller.php']));
		$this->assertSame([], $this->errorsFor(['inherited-unchecked.php']));
	}

	public function testWritingHandlerWithCapabilityCheckButNoNonce(): void
	{
		$this->assertSame([
			'missing-nonce.php:6 Handler Example\Import\handle_import() for hook "wp_ajax_example_import" writes data, but never reaches a nonce check.',
		], $this->errorsFor(['missing-nonce.php']));
	}

	public function testSavePostIsNotCheckedByDefault(): void
	{
		$this->assertSame([], $this->errorsFor(['save-post-meta.php']));
	}

	public function testInputWriteHookNeedsInputAndWrite(): void
	{
		$this->assertSame([], $this->errorsFor(['admin-init-closure.php']));
		$this->assertSame([], $this->errorsFor(['admin-init-read-only.php']));
		$this->assertSame([
			'raw-body-wpdb.php:6 Handler Example\Webhook\receive() for hook "admin_init" writes data, but never reaches a nonce check.',
		], $this->errorsFor(['raw-body-wpdb.php']));
	}

	public function testHandlerWithoutWriteIsNotReported(): void
	{
		$this->assertSame([], $this->errorsFor(['cycle.php']));
		$this->assertSame([], $this->errorsFor(['core-calls.php']));
	}

	public function testPublicTwinAndUnknownTargetsStaySilent(): void
	{
		$this->assertSame([], $this->errorsFor(['dynamic-hook.php']));
		$this->assertSame([], $this->errorsFor(['unknown-callee.php']));
	}

	public function testClosureCallingAnAnalysedClass(): void
	{
		$this->assertSame([
			'closure-typed-call.php:12 Handler closure for hook "admin_init" writes data, but never reaches a nonce check.',
		], $this->errorsFor(['closure-typed-call.php']));
	}

	public function testHandlerAlsoRunByAPublicHookIsPublic(): void
	{
		$message = 'csv-export.php:6 Handler Example\Csv\export() for hook "wp_ajax_example_export_csv" writes data, but never reaches a nonce check.';

		$this->assertSame([$message], $this->errorsFor(['csv-export.php']));
		$this->assertSame([], $this->errorsFor(['csv-export.php', 'csv-public.php']));
	}

	public function testOnlyQueriesThatMayWriteCountAsWrites(): void
	{
		$this->assertSame([
			'wpdb-queries.php:10 Handler Example\Queries\dynamic() for hook "wp_ajax_example_query_dynamic" writes data, but never reaches a nonce check.',
			'wpdb-queries.php:9 Handler Example\Queries\write() for hook "wp_ajax_example_query_write" writes data, but never reaches a nonce check.',
		], $this->errorsFor(['wpdb-queries.php']));
	}

	public function testRegisteringScopeWithANonceCheckGatesTheHandler(): void
	{
		$this->assertSame([], $this->errorsFor(['gated-registration.php']));
	}

	public function testWriteInAnOverrideIsNotAWriteOfTheHandler(): void
	{
		$this->assertSame([], $this->errorsFor(['virtual-siblings.php']));
	}

	public function testPrepareOnAnotherClassDoesNotMakeSqlKnown(): void
	{
		$this->assertSame([
			'wpdb-foreign-prepare.php:12 Handler Example\ForeignPrepare\handle() for hook "wp_ajax_example_foreign_prepare" writes data, but never reaches a nonce check.',
		], $this->errorsFor(['wpdb-foreign-prepare.php']));
	}

	public function testNonceStatementBeforeTheRegistrationGatesIt(): void
	{
		$this->assertSame([], $this->errorsFor(['registration-gates.php']));
	}
}
