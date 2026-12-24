<?php
/**
 * SleepTest class file
 *
 * @package Mantle
 */

namespace Mantle\Tests\Support;

use Carbon\CarbonInterval;
use DateInterval;
use Mantle\Support\Carbon;
use Mantle\Support\Sleep;
use Mantle\Testing\FrameworkTestCase;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;

use function Mantle\Support\Helpers\retry;

#[Group( 'support' )]
class SleepTest extends FrameworkTestCase {
	protected function tearDown(): void {
		Carbon::set_test_now();

		parent::tearDown();
	}

	public function test_it_sleeps_for_the_duration(): void {
		$start = hrtime( true );

		Sleep::for( 20 )->milliseconds();
		Sleep::usleep( 10_000 );

		$this->assertGreaterThanOrEqual( 30, ( hrtime( true ) - $start ) / 1_000_000 );
	}

	public function test_faking_skips_the_wait_and_records_each_unit(): void {
		Sleep::fake();

		$start = hrtime( true );

		Sleep::for( 1 )->minute();
		Sleep::for( 2 )->minutes();
		Sleep::for( 3 )->seconds();
		Sleep::sleep( 1.5 );
		Sleep::for( 5 )->milliseconds();
		Sleep::usleep( 7 );
		Sleep::for( 1 )->second()->and( 500 )->milliseconds();
		Sleep::for( new DateInterval( 'PT4S' ) );

		$this->assertLessThan( 1_000, ( hrtime( true ) - $start ) / 1_000_000 );

		Sleep::assert_slept_times( 8 );
		Sleep::assert_sequence(
			[
				Sleep::for( 60 )->seconds(),
				Sleep::for( 120 )->seconds(),
				Sleep::for( 3000 )->milliseconds(),
				Sleep::for( 1_500_000 )->microseconds(),
				Sleep::for( 5000 )->microseconds(),
				null,
				Sleep::for( 1500 )->milliseconds(),
				Sleep::for( 4 )->seconds(),
			]
		);
		Sleep::assert_slept( static fn ( CarbonInterval $duration ): bool => 7.0 === (float) $duration->totalMicroseconds );
	}

	public function test_assertions_fail_when_the_sleeps_do_not_match(): void {
		Sleep::fake();

		Sleep::assert_never_slept();
		Sleep::assert_insomniac();

		Sleep::for( 1 )->second();

		foreach (
			[
				static fn () => Sleep::assert_never_slept(),
				static fn () => Sleep::assert_insomniac(),
				static fn () => Sleep::assert_slept_times( 2 ),
				static fn () => Sleep::assert_sequence( [ Sleep::for( 2 )->seconds() ] ),
				static fn () => Sleep::assert_slept( static fn (): bool => false ),
			] as $assertion
		) {
			try {
				$assertion();
			} catch ( AssertionFailedError ) {
				continue;
			}

			$this->fail( 'The assertion should have failed.' );
		}
	}

	public function test_until_waits_until_the_given_time(): void {
		Carbon::set_test_now( '2026-01-01 00:00:00' );
		Sleep::fake();

		Sleep::until( Carbon::now()->addSeconds( 90 ) );
		Sleep::until( Carbon::now()->addSeconds( 5 )->getTimestamp() );
		Sleep::until( Carbon::now()->subHour() );

		Sleep::assert_sequence(
			[
				Sleep::for( 90 )->seconds(),
				Sleep::for( 5 )->seconds(),
				Sleep::for( 0 )->seconds(),
			]
		);
	}

	public function test_faking_can_move_the_clock(): void {
		Carbon::set_test_now( '2026-01-01 00:00:00' );
		Sleep::fake( sync_with_carbon: true );

		Sleep::for( 10 )->seconds();

		$this->assertSame( '2026-01-01 00:00:10', Carbon::now()->toDateTimeString() );
	}

	public function test_callbacks_run_when_a_sleep_is_faked(): void {
		Sleep::fake();

		$slept = [];

		Sleep::when_faking_sleep(
			static function ( CarbonInterval $duration ) use ( &$slept ): void {
				$slept[] = $duration->totalSeconds;
			}
		);

		$this->assertSame( 'done', Sleep::for( 2 )->seconds()->then( static fn () => 'done' ) );
		$this->assertEquals( [ 2 ], $slept );
	}

	public function test_sleeping_can_be_conditional(): void {
		Sleep::fake();

		Sleep::for( 1 )->second()->when( false );
		Sleep::for( 1 )->second()->unless( static fn (): bool => true );
		Sleep::for( 1 )->second()->when( static fn ( Sleep $sleep ): bool => true );

		Sleep::assert_slept_times( 1 );
	}

	public function test_it_keeps_sleeping_while_the_callback_returns_true(): void {
		$checks = 0;

		Sleep::for( 1 )->microsecond()->while(
			static function () use ( &$checks ): bool {
				return ++$checks < 3;
			}
		);

		$this->assertSame( 3, $checks );
	}

	public function test_a_duration_needs_a_unit(): void {
		$this->expectException( RuntimeException::class );
		$this->expectExceptionMessage( 'Unknown duration unit.' );

		Sleep::for( 5 );
	}

	public function test_stray_sleeping_can_be_prevented(): void {
		Sleep::prevent_stray_sleeping();

		$this->assertTrue( Sleep::preventing_stray_sleeping() );
		$this->expectException( RuntimeException::class );
		$this->expectExceptionMessage( 'without faking' );

		Sleep::for( 1 )->second();
	}

	public function test_retry_sleeps_through_sleep(): void {
		Sleep::fake();

		$result = retry(
			3,
			static fn ( int $attempts ) => $attempts < 3 ? throw new RuntimeException() : 'ok',
			2000,
		);

		$this->assertSame( 'ok', $result );
		Sleep::assert_sequence( [ Sleep::for( 2 )->seconds(), Sleep::for( 2 )->seconds() ] );
	}

	public function test_faking_is_left_on_for_the_next_test(): void {
		Sleep::fake();
		Sleep::prevent_stray_sleeping();

		Sleep::for( 1 )->microsecond();

		Sleep::assert_slept_times( 1 );
	}

	#[Depends( 'test_faking_is_left_on_for_the_next_test' )]
	public function test_faking_ends_after_each_test(): void {
		$this->assertFalse( Sleep::preventing_stray_sleeping() );

		Sleep::for( 1 )->microsecond();

		Sleep::assert_never_slept();
	}
}
