<?php
namespace Mantle\Tests\Testing\Concerns;

use Mantle\Testing\FrameworkTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\ExpectationFailedException;

/**
 * @group testing
 */
#[Group( 'testing' )]
class InteractsWithHooksTest extends FrameworkTestCase {
	public function test_hook_applied(): void {
		$this->assertHookNotApplied( 'hook_to_check' );
		$this->assertHookNotApplied( 'filter_to_check' );

		do_action( 'hook_to_check' );
		apply_filters( 'filter_to_check', null );

		$this->assertHookApplied( 'hook_to_check', 1 );
		$this->assertHookApplied( 'filter_to_check', 1 );
	}

	public function test_hook_applied_declaration(): void {
		$this->expectApplied( 'action_to_check' )
			->twice()
			->with( 'value_to_check', 'secondary_value_to_check' );

		$this->expectApplied( 'action_that_shouldnt_fire' )->never();

		do_action( 'action_to_check', 'value_to_check', 'secondary_value_to_check' );
		do_action( 'action_to_check', 'value_to_check', 'secondary_value_to_check' );

		$this->expectApplied( 'falsey_filter_to_check' )
			->once()
			->andReturnFalse();

		add_filter( 'falsey_filter_to_check', '__return_false' );
		apply_filters( 'falsey_filter_to_check', true );
	}

	public function test_hook_added_declaration(): void {
		$this->expectAdded( 'hook_to_add' )
			->once()
			->andReturn( true );

		add_action( 'hook_to_add', '__return_true' ); // @phpstan-ignore phpstanWP.hookCallback.actionReturnValue (__return_true returns a value; add_action expects a void callback on purpose)

		$this->expectAdded( 'filter_to_add', '__return_true' );

		add_filter( 'filter_to_add', '__return_true' );
	}

	public static function static_handle(): void {}

	public function test_hook_callback_count(): void {
		$object = new class() {
			public function handle(): void {}

			public function other(): void {}
		};

		$this->assertHookCallbackCount( 'callback_count_hook', $object::class, 'handle', 0 );

		add_action( 'callback_count_hook', [ $object, 'handle' ] );
		add_action( 'callback_count_hook', [ $object, 'handle' ], 20 );
		add_action( 'callback_count_hook', [ $object, 'other' ] );

		$this->assertHookCallbackCount( 'callback_count_hook', $object::class, 'handle', 2 );
		$this->assertHookCallbackCount( 'callback_count_hook', $object::class, 'handle', 1, 10 );
		$this->assertHookCallbackCount( 'callback_count_hook', $object::class, 'handle', 1, 20 );
		$this->assertHookCallbackCount( 'callback_count_hook', $object::class, 'handle', 0, 30 );
		$this->assertHookCallbackCount( 'callback_count_hook', $object::class, 'other', 1 );
		$this->assertHookCallbackCount( 'callback_count_hook', $object::class, 'missing', 0 );
		$this->assertHookCallbackCount( 'other_hook', $object::class, 'handle', 0 );
	}

	public function test_hook_callback_count_matches_the_exact_class_and_ignores_other_callbacks(): void {
		$first = new class() {
			public function handle(): void {}
		};

		$second = new class() {
			public function handle(): void {}
		};

		add_action( 'callback_count_hook', [ $first, 'handle' ] );
		add_action( 'callback_count_hook', [ $second, 'handle' ] );
		add_action( 'callback_count_hook', [ self::class, 'static_handle' ] );
		add_action( 'callback_count_hook', static function (): void {} );

		$this->assertHookCallbackCount( 'callback_count_hook', $first::class, 'handle', 1 );
		$this->assertHookCallbackCount( 'callback_count_hook', $second::class, 'handle', 1 );
		$this->assertHookCallbackCount( 'callback_count_hook', self::class, 'static_handle', 0 );
	}

	public function test_hook_callback_count_fails_on_mismatch(): void {
		$object = new class() {
			public function handle(): void {}
		};

		add_action( 'callback_count_hook', [ $object, 'handle' ] );

		$this->expectException( ExpectationFailedException::class );

		$this->assertHookCallbackCount( 'callback_count_hook', $object::class, 'handle', 2 );
	}

	public function test_hook_return_boolean(): void {
		$this->expectApplied( 'true_hook_to_add' )->once()->andReturnTrue();
		$this->expectApplied( 'false_hook_to_add' )->once()->andReturnFalse();
		$this->expectApplied( 'true_hook_to_add' )->once()->andReturnBoolean();
		$this->expectApplied( 'false_hook_to_add' )->once()->andReturnBoolean();

		add_filter( 'true_hook_to_add', '__return_true' );
		add_filter( 'false_hook_to_add', '__return_false' );

		$this->assertTrue( apply_filters( 'true_hook_to_add', false ) );
		$this->assertFalse( apply_filters( 'false_hook_to_add', true ) );
	}

	public function test_hook_return_callable_string(): void {
		$this->expectApplied( 'callable_string_hook_to_add' )->once()->andReturn( '__return_false' );

		add_filter( 'callable_string_hook_to_add', static fn () => '__return_false' );

		apply_filters( 'callable_string_hook_to_add', 'passed-value' );
	}

	public function test_hook_return_truthy_falsy(): void {
		$this->expectApplied( 'truthy_hook_to_add' )->once()->andReturnTruthy();
		$this->expectApplied( 'falsy_hook_to_add' )->once()->andReturnFalsy();

		add_filter( 'truthy_hook_to_add', static fn () => 123 );
		add_filter( 'falsy_hook_to_add', static fn () => 0 );

		apply_filters( 'truthy_hook_to_add', false );
		apply_filters( 'falsy_hook_to_add', true );
	}

	public function test_hook_return_null(): void {
		$this->expectApplied( 'null_hook_to_add' )->once()->andReturnNull();

		add_filter( 'null_hook_to_add', '__return_null' );

		$this->assertNull( apply_filters( 'null_hook_to_add', 'not_null' ) );
	}

	public function test_hook_return_empty(): void {
		$this->expectApplied( 'empty_hook_to_add' )->once()->andReturnEmpty();

		add_filter( 'empty_hook_to_add', static fn () => '' );

		$this->assertEmpty( apply_filters( 'empty_hook_to_add', 'not_empty' ) );
	}

	public function test_hook_return_array(): void {
		$this->expectApplied( 'array_hook_to_add' )->once()->andReturnArray();

		add_filter( 'array_hook_to_add', static fn () => [] );

		$this->assertIsArray( apply_filters( 'array_hook_to_add', 'not_array' ) );
	}

	public function test_hook_return_string(): void {
		$this->expectApplied( 'string_hook_to_add' )->once()->andReturnString();

		add_filter( 'string_hook_to_add', static fn () => 'string' );

		$this->assertIsString( apply_filters( 'string_hook_to_add', 'not_string' ) );
	}

	public function test_hook_return_int(): void {
		$this->expectApplied( 'int_hook_to_add' )->once()->andReturnInteger();

		add_filter( 'int_hook_to_add', static fn () => 123 );

		$this->assertIsInt( apply_filters( 'int_hook_to_add', 'not_int' ) );
	}

	public function test_hook_applied_event(): void {
		$this->expectApplied( Example_Event::class )->once();

		app()['events']->dispatch( new Example_Event() );

		$this->assertHookApplied( Example_Event::class, 1 );
	}

	public function test_hook_returns_callback(): void {
		$passed_value = null;

		$this->expectApplied( 'callback_hook_to_add' )->once()->andReturn(
			static function ( $value ) use ( &$passed_value ) {
				$passed_value = $value;

				return 'filtered-value' === $value;
			}
		);

		add_filter( 'callback_hook_to_add', static fn () => 'filtered-value' );

		apply_filters( 'callback_hook_to_add', 'passed-value' );
	}
}

class Example_Event {}
