<?php

declare(strict_types=1);

namespace HM\PHPStan\Tests\RequestHandler;

use HM\PHPStan\RequestHandler\MissingCapabilityRule;
use HM\PHPStan\RequestHandler\RequestHandlerConfig;
use PHPStan\Rules\Rule;

/**
 * @extends RequestHandlerTestCase<MissingCapabilityRule>
 */
final class MissingCapabilityRuleTest extends RequestHandlerTestCase
{
	private ?RequestHandlerConfig $config = null;

	protected function getRule(): Rule
	{
		return new MissingCapabilityRule($this->createScanner());
	}

	protected function getConfig(): RequestHandlerConfig
	{
		return $this->config ?? parent::getConfig();
	}

	public function testHandlerWithNonceButNoCapabilityCheck(): void
	{
		$this->assertSame([
			'reindex-handler.php:7 Handler Example\Reindex\Reindexer::reindex() for hook "wp_ajax_example_reindex" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['reindex-handler.php']));
	}

	public function testCoreHooksThatShareAHandlerPrefixAreNotHandlers(): void
	{
		$this->assertSame([], $this->errorsFor(['core-prefixed-hooks.php']));
	}

	public function testBareNoprivHookIsPublic(): void
	{
		$this->assertSame([], $this->errorsFor(['nopriv-bare.php']));
	}

	public function testCapabilityCheckInAnotherFile(): void
	{
		$this->assertSame([], $this->errorsFor(['delegating-handler.php', 'guard-functions.php']));
	}

	public function testHandlerIsSilentWithoutTheFileThatDefinesTheCheck(): void
	{
		$this->assertSame([], $this->errorsFor(['delegating-handler.php']));
	}

	public function testPublicTwinInAnotherFile(): void
	{
		$this->assertSame([], $this->errorsFor(['public-search.php', 'public-search-nopriv.php']));
		$this->assertCount(1, $this->errorsFor(['public-search.php']));
	}

	public function testUnknownCallsOnlySilenceWithinOneCallOfTheHandler(): void
	{
		$this->assertSame([
			'deep-unknown.php:6 Handler Example\Deep\sync_deep() for hook "wp_ajax_example_sync_deep" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['deep-unknown.php']));
	}

	public function testCapabilityCheckInNestedClosure(): void
	{
		$this->assertSame([], $this->errorsFor(['check-in-nested-closure.php']));
	}

	public function testCapabilityCheckInGuardMethod(): void
	{
		$this->assertSame([], $this->errorsFor(['export-controller.php']));
	}

	public function testClosureOnInputWriteHook(): void
	{
		$this->assertSame([
			'admin-init-closure.php:6 Handler closure for hook "admin_init" reads request input and writes data, but never reaches a capability check.',
		], $this->errorsFor(['admin-init-closure.php']));
	}

	public function testInputWriteHookWithoutWrite(): void
	{
		$this->assertSame([], $this->errorsFor(['admin-init-read-only.php']));
	}

	public function testSavePostIsNotCheckedByDefault(): void
	{
		$this->assertSame([], $this->errorsFor(['save-post-meta.php']));
	}

	public function testRawBodyAndWpdbWrite(): void
	{
		$this->assertSame([
			'raw-body-wpdb.php:6 Handler Example\Webhook\receive() for hook "admin_init" reads request input and writes data, but never reaches a capability check.',
		], $this->errorsFor(['raw-body-wpdb.php']));
	}

	public function testUnknownCallTargetsStaySilent(): void
	{
		$this->assertSame([], $this->errorsFor(['interface-handler.php']));
		$this->assertSame([], $this->errorsFor(['unknown-callee.php']));
		$this->assertSame([], $this->errorsFor(['unanalysed-handler.php']));
	}

	public function testDynamicHookNameStaysSilent(): void
	{
		$this->assertSame([], $this->errorsFor(['dynamic-hook.php']));
	}

	public function testCapabilityHelperNotInConfig(): void
	{
		$this->assertSame([
			'auth-helper.php:15 Handler Example\AdminPage::handle() for hook "wp_ajax_example_admin" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['auth-helper.php']));
	}

	public function testCapabilityHelperFromConfig(): void
	{
		$this->config = new RequestHandlerConfig(
			['wp_ajax_*', 'admin_post_*'],
			['admin_init'],
			[],
			['current_user_can', '\Example\Auth::require_admin'],
			['check_ajax_referer'],
			['update_option'],
		);

		$this->assertSame([], $this->errorsFor(['auth-helper.php']));
	}

	public function testCapabilityCheckInParentClassHandler(): void
	{
		$this->assertSame([
			'inherited-unchecked.php:14 Handler Example\Unchecked\BaseController::handle() for hook "wp_ajax_example_child" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['inherited-unchecked.php']));
		$this->assertSame([], $this->errorsFor(['inherited-checked.php']));
	}

	public function testFirstClassCallableHandler(): void
	{
		$this->assertSame([
			'first-class-callable.php:7 Handler Example\Callable\Controller::handle() for hook "wp_ajax_example_x" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['first-class-callable.php']));
	}

	public function testRecursionTerminates(): void
	{
		$this->assertSame([
			'cycle.php:6 Handler Example\Cycle\first() for hook "wp_ajax_example_cycle" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['cycle.php']));
	}

	public function testCoreFunctionsAreKnown(): void
	{
		$this->assertSame([
			'core-calls.php:6 Handler Example\Core\handle() for hook "wp_ajax_example_core" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['core-calls.php']));
	}

	public function testWritingHandlerWithCapabilityCheck(): void
	{
		$this->assertSame([], $this->errorsFor(['missing-nonce.php']));
	}

	public function testClosureCallingAnAnalysedClass(): void
	{
		$this->assertSame([
			'closure-typed-call.php:12 Handler closure for hook "admin_init" reads request input and writes data, but never reaches a capability check.',
		], $this->errorsFor(['closure-typed-call.php']));
	}

	public function testClosureCallingAnInterfaceStaysSilent(): void
	{
		$this->assertSame([], $this->errorsFor(['closure-interface-call.php']));
	}

	public function testVendorCodeDoesNotSilenceTheHandler(): void
	{
		$this->assertSame([
			'vendor-callee.php:9 Handler Example\Remote\Syncer::handle() for hook "wp_ajax_example_sync" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['vendor-callee.php']));
	}

	public function testMissingLibraryStaysSilent(): void
	{
		$this->assertSame([], $this->errorsFor(['missing-library.php']));
	}

	public function testClosuresOnTheSameLineAreSeparate(): void
	{
		$this->assertSame([
			'two-closures.php:6 Handler closure for hook "admin_init" reads request input and writes data, but never reaches a capability check.',
		], $this->errorsFor(['two-closures.php']));
	}

	public function testHandlerAlsoRunByAPublicHookIsPublic(): void
	{
		$message = 'csv-export.php:6 Handler Example\Csv\export() for hook "wp_ajax_example_export_csv" never reaches a capability check, so any logged-in user can run it.';

		$this->assertSame([$message], $this->errorsFor(['csv-export.php']));
		$this->assertSame([], $this->errorsFor(['csv-export.php', 'csv-public.php']));
	}

	public function testInputWriteHandlerAlsoRunByInitIsPublic(): void
	{
		$message = 'csv-admin.php:6 Handler Example\Csv\export_admin() for hook "admin_init" reads request input and writes data, but never reaches a capability check.';

		$this->assertSame([$message], $this->errorsFor(['csv-admin.php']));
		$this->assertSame([], $this->errorsFor(['csv-admin.php', 'csv-admin-init.php']));
	}

	public function testCapabilityCheckInAFunctionCalledFromANestedClosure(): void
	{
		$this->assertSame([], $this->errorsFor(['nested-closure-callee.php']));
	}

	public function testUnknownCallInANestedClosureStaysSilent(): void
	{
		$this->assertSame([], $this->errorsFor(['nested-closure-unknown.php']));
	}

	public function testHandlerCalledFromANestedClosureOfAPublicHandlerIsPublic(): void
	{
		$this->assertSame([], $this->errorsFor(['nested-public.php']));
	}

	public function testConstructorsAreFollowed(): void
	{
		$this->assertSame([
			'new-constructor-check.php:18 Handler Example\Ctor\plain() for hook "wp_ajax_example_ctor_plain" never reaches a capability check, so any logged-in user can run it.',
			'new-constructor-check.php:19 Handler Example\Ctor\core() for hook "wp_ajax_example_ctor_core" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['new-constructor-check.php']));
	}

	public function testUnresolvableConstructorsAndIncludesStaySilent(): void
	{
		$this->assertSame([], $this->errorsFor(['new-unknown.php']));
	}

	public function testCheckInAnOverrideOfAMethodCalledOnThis(): void
	{
		$this->assertSame([
			'virtual-dispatch.php:25 Handler Example\Virtual\BaseController::handle_exact() for hook "wp_ajax_example_virtual_exact" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['virtual-dispatch.php']));
	}

	public function testTraitRegistrationIsReportedOnceInTheTraitFile(): void
	{
		$errors = $this->errorsFor(['trait-users.php', 'trait-handler.php']);

		$this->assertCount(1, $errors);
		$this->assertStringStartsWith('trait-handler.php:7 Handler ', $errors[0]);
	}

	public function testRegisteringScopeWithACapabilityCheckGatesTheHandler(): void
	{
		$this->assertSame([
			'gated-registration.php:22 Handler Example\Gated\handle() for hook "wp_ajax_example_open" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['gated-registration.php']));
	}

	public function testMethodOfAnAnonymousClassIsNotBookedToTheClosure(): void
	{
		$this->assertSame([], $this->errorsFor(['anonymous-class-in-closure.php']));
	}

	public function testPublicHooksFromAListOfNames(): void
	{
		$this->assertSame([], $this->errorsFor(['union-public-hook.php']));
	}

	public function testAssigningToASuperglobalIsNotReadingInput(): void
	{
		$this->assertSame([], $this->errorsFor(['superglobal-assignment.php']));
	}

	public function testNamedArguments(): void
	{
		$this->assertSame([
			'named-arguments.php:6 Handler Example\Named\handle() for hook "wp_ajax_example_named" never reaches a capability check, so any logged-in user can run it.',
			'named-arguments.php:7 Handler Example\Named\read_body() for hook "admin_init" reads request input and writes data, but never reaches a capability check.',
		], $this->errorsFor(['named-arguments.php']));
	}

	public function testUserHasCapCountsAsACapabilityCheck(): void
	{
		$this->assertSame([], $this->errorsFor(['has-cap.php']));
	}

	public function testOverrideInASiblingOfTheReceiverIsNotFollowed(): void
	{
		$this->assertSame([
			'virtual-siblings.php:40 Handler Example\Siblings\handle_plain() for hook "wp_ajax_example_sibling_plain" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['virtual-siblings.php']));
	}

	public function testRegisteredClosuresAreNotCalledByTheirScope(): void
	{
		$this->assertSame([
			'registered-closures.php:15 Handler Example\Registered\handle() for hook "wp_ajax_example_registered_shutdown" never reaches a capability check, so any logged-in user can run it.',
			'registered-closures.php:7 Handler closure for hook "wp_ajax_example_registered_inner" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['registered-closures.php']));
	}

	public function testTraitUsedByGuardedAndOpenClassesReportsInEitherOrder(): void
	{
		$this->assertSame([
			'trait-split.php:7 Handler Example\TraitSplit\OpenHandler::handle() for hook "wp_ajax_example_trait_split" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['trait-split.php']));
		$this->assertSame([
			'trait-split-reversed.php:7 Handler Example\TraitSplitReversed\OpenHandler::handle() for hook "wp_ajax_example_trait_split_reversed" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['trait-split-reversed.php']));
	}

	public function testTwoCallbacksOnOneLineAndHook(): void
	{
		$this->assertSame([
			'same-line-registrations.php:6 Handler Example\Pair\open() for hook "wp_ajax_example_pair" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['same-line-registrations.php']));
	}

	public function testACheckBeforeTheRegistrationGatesIt(): void
	{
		$this->assertSame([
			'guarded-registration.php:36 Handler Example\Guarded\handle() for hook "wp_ajax_example_guard_other" never reaches a capability check, so any logged-in user can run it.',
			'guarded-registration.php:6 Handler Example\Guarded\handle() for hook "wp_ajax_example_guard_late" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['guarded-registration.php']));
	}

	public function testChecksOfAnyShapeBeforeTheRegistrationGateIt(): void
	{
		$this->assertSame([
			'registration-gates.php:44 Handler Example\Gates\handle() for hook "wp_ajax_example_gate_helper" never reaches a capability check, so any logged-in user can run it.',
			'registration-gates.php:53 Handler Example\Gates\handle() for hook "wp_ajax_example_gate_closure" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['registration-gates.php']));
	}

	public function testConfiguredHelperBeforeTheRegistrationGatesIt(): void
	{
		$this->config = new RequestHandlerConfig(
			['wp_ajax_*', 'admin_post_*'],
			['admin_init'],
			[],
			['current_user_can', 'WP_User::has_cap', 'Example\Gates\Auth::require_admin'],
			['check_ajax_referer'],
			['update_option'],
		);

		$this->assertSame([
			'registration-gates.php:53 Handler Example\Gates\handle() for hook "wp_ajax_example_gate_closure" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['registration-gates.php']));
	}

	public function testNewStaticInAnOverridableClassAndAnonymousClassesAreUnknown(): void
	{
		$this->assertSame([
			'new-static.php:19 Handler Example\NewStatic\final_factory() for hook "wp_ajax_example_new_final" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['new-static.php']));
	}

	public function testCompoundAssignmentToASuperglobalReadsIt(): void
	{
		$this->assertSame([
			'superglobal-compound.php:6 Handler Example\SuperglobalCompound\save() for hook "admin_init" reads request input and writes data, but never reaches a capability check.',
		], $this->errorsFor(['superglobal-compound.php']));
	}

	public function testIncludesOfWordPressCoreFilesAreKnown(): void
	{
		$this->assertSame([
			'core-include.php:6 Handler Example\CoreInclude\handle() for hook "wp_ajax_example_core_include" never reaches a capability check, so any logged-in user can run it.',
		], $this->errorsFor(['core-include.php']));
	}
}
