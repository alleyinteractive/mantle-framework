<?php
/**
 * Sleep class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Support;

use Carbon\CarbonInterval;
use Closure;
use DateInterval;
use DateTimeInterface;
use Mantle\Support\Traits\Macroable;
use PHPUnit\Framework\Assert as PHPUnit;
use RuntimeException;

use function Mantle\Support\Helpers\value;

/**
 * Sleep that tests can fake.
 *
 * The wait happens when the instance is destroyed, or when `then()` is called:
 *
 *     Sleep::for( 2 )->seconds();
 *
 * A port of Laravel's `Illuminate\Support\Sleep`.
 */
class Sleep {
	use Macroable;

	/**
	 * Callbacks to run on each faked sleep.
	 *
	 * @var array<int, callable(CarbonInterval): mixed>
	 */
	protected static array $fake_sleep_callbacks = [];

	/**
	 * Keep Carbon's "now" in sync when faking sleeps.
	 */
	protected static bool $sync_with_carbon = false;

	/**
	 * Whether all sleeping is faked.
	 */
	protected static bool $fake = false;

	/**
	 * The durations of the faked sleeps.
	 *
	 * @var array<int, CarbonInterval>
	 */
	protected static array $sequence = [];

	/**
	 * Whether to throw an exception on a sleep that isn't faked.
	 */
	protected static bool $prevent_stray_sleeping = false;

	/**
	 * The total duration to sleep.
	 */
	public CarbonInterval $duration;

	/**
	 * The callback that determines if sleeping should continue.
	 */
	public ?Closure $while = null;

	/**
	 * The number waiting for a unit.
	 */
	protected int|float|null $pending = null;

	/**
	 * Whether the instance should sleep.
	 */
	protected bool $should_sleep = true;

	/**
	 * Whether the instance already slept through `then()`.
	 */
	protected bool $already_slept = false;

	/**
	 * Constructor.
	 *
	 * @param int|float|DateInterval $duration A number that needs a unit, or an interval.
	 */
	public function __construct( int|float|DateInterval $duration ) {
		$this->duration( $duration );
	}

	/**
	 * Sleep when the instance is destroyed.
	 */
	public function __destruct() {
		$this->goodnight();
	}

	/**
	 * Sleep for the given duration.
	 *
	 * @param int|float|DateInterval $duration A number that needs a unit, or an interval.
	 */
	public static function for( int|float|DateInterval $duration ): static {
		return new static( $duration ); // @phpstan-ignore new.static
	}

	/**
	 * Sleep until the given time.
	 *
	 * @param DateTimeInterface|int|float|numeric-string $timestamp Date or Unix timestamp.
	 */
	public static function until( DateTimeInterface|int|float|string $timestamp ): static {
		if ( is_numeric( $timestamp ) ) {
			$timestamp = Carbon::createFromTimestamp( $timestamp, date_default_timezone_get() );
		}

		return static::for( Carbon::now()->diff( $timestamp ) );
	}

	/**
	 * Sleep for the given number of microseconds.
	 *
	 * @param int|float $duration Microseconds.
	 */
	public static function usleep( int|float $duration ): static {
		return static::for( $duration )->microseconds();
	}

	/**
	 * Sleep for the given number of seconds.
	 *
	 * @param int|float $duration Seconds.
	 */
	public static function sleep( int|float $duration ): static {
		return static::for( $duration )->seconds();
	}

	/**
	 * Count the pending number as minutes.
	 */
	public function minutes(): static {
		$this->duration->add( 'minutes', $this->pull_pending() );

		return $this;
	}

	/**
	 * Alias of `minutes()`.
	 */
	public function minute(): static {
		return $this->minutes();
	}

	/**
	 * Count the pending number as seconds.
	 */
	public function seconds(): static {
		$this->duration->add( 'seconds', $this->pull_pending() );

		return $this;
	}

	/**
	 * Alias of `seconds()`.
	 */
	public function second(): static {
		return $this->seconds();
	}

	/**
	 * Count the pending number as milliseconds.
	 */
	public function milliseconds(): static {
		$this->duration->add( 'milliseconds', $this->pull_pending() );

		return $this;
	}

	/**
	 * Alias of `milliseconds()`.
	 */
	public function millisecond(): static {
		return $this->milliseconds();
	}

	/**
	 * Count the pending number as microseconds.
	 */
	public function microseconds(): static {
		$this->duration->add( 'microseconds', $this->pull_pending() );

		return $this;
	}

	/**
	 * Alias of `microseconds()`.
	 */
	public function microsecond(): static {
		return $this->microseconds();
	}

	/**
	 * Add more time, which needs its own unit.
	 *
	 * @param int|float $duration Amount to add.
	 */
	public function and( int|float $duration ): static {
		$this->pending = $duration;

		return $this;
	}

	/**
	 * Keep sleeping while the callback returns true. Ignored when faking.
	 *
	 * @param Closure $callback Checked before each sleep.
	 */
	public function while( Closure $callback ): static {
		$this->while = $callback;

		return $this;
	}

	/**
	 * Sleep now, then run the callback.
	 *
	 * @param callable $then Callback to run.
	 */
	public function then( callable $then ): mixed {
		$this->goodnight();

		$this->already_slept = true;

		return $then();
	}

	/**
	 * Only sleep when the condition is true.
	 *
	 * @param (Closure(static): bool)|bool $condition Condition to check.
	 */
	public function when( Closure|bool $condition ): static {
		$this->should_sleep = (bool) value( $condition, $this );

		return $this;
	}

	/**
	 * Don't sleep when the condition is true.
	 *
	 * @param (Closure(static): bool)|bool $condition Condition to check.
	 */
	public function unless( Closure|bool $condition ): static {
		return $this->when( ! value( $condition, $this ) );
	}

	/**
	 * Fake all sleeping and record the durations. Also clears any recorded sleeps.
	 *
	 * Mantle's test case turns faking off again after each test.
	 *
	 * @param bool $value Optional. Whether to fake.
	 * @param bool $sync_with_carbon Optional. Move Carbon's test "now" forward on each sleep.
	 */
	public static function fake( bool $value = true, bool $sync_with_carbon = false ): void {
		static::$fake = $value;

		static::$sequence               = [];
		static::$fake_sleep_callbacks   = [];
		static::$sync_with_carbon       = $sync_with_carbon;
		static::$prevent_stray_sleeping = false;
	}

	/**
	 * Throw an exception on any sleep that isn't faked.
	 *
	 * @param bool $prevent Optional. Whether to prevent.
	 */
	public static function prevent_stray_sleeping( bool $prevent = true ): void {
		static::$prevent_stray_sleeping = $prevent;
	}

	/**
	 * Determine if stray sleeps are being prevented.
	 */
	public static function preventing_stray_sleeping(): bool {
		return static::$prevent_stray_sleeping;
	}

	/**
	 * Run a callback on each faked sleep.
	 *
	 * @param callable(CarbonInterval): mixed $callback Receives the duration.
	 */
	public static function when_faking_sleep( callable $callback ): void {
		static::$fake_sleep_callbacks[] = $callback;
	}

	/**
	 * Move Carbon's "now" forward on each faked sleep.
	 *
	 * @param bool $value Optional. Whether to sync.
	 */
	public static function sync_with_carbon( bool $value = true ): void {
		static::$sync_with_carbon = $value;
	}

	/**
	 * Assert that a matching sleep happened a number of times.
	 *
	 * @param Closure(CarbonInterval): bool $expected Matches a sleep.
	 * @param int                           $times Optional. Expected number of matches.
	 */
	public static function assert_slept( Closure $expected, int $times = 1 ): void {
		$count = count( array_filter( static::$sequence, $expected ) );

		PHPUnit::assertSame( $times, $count, "The expected sleep was found [{$count}] times instead of [{$times}]." );
	}

	/**
	 * Assert the number of sleeps.
	 *
	 * @param int $expected Expected number of sleeps.
	 */
	public static function assert_slept_times( int $expected ): void {
		$count = count( static::$sequence );

		PHPUnit::assertSame( $expected, $count, "Expected [{$expected}] sleeps but found [{$count}]." );
	}

	/**
	 * Assert the sleeps happened in this order.
	 *
	 * @param array<int, Sleep|null> $sequence Expected sleeps. `null` matches any duration.
	 */
	public static function assert_sequence( array $sequence ): void {
		// The expected instances only describe durations, so they must not sleep.
		foreach ( $sequence as $expected ) {
			if ( $expected instanceof self ) {
				$expected->should_sleep = false;
			}
		}

		static::assert_slept_times( count( $sequence ) );

		foreach ( array_values( $sequence ) as $index => $expected ) {
			if ( null === $expected ) {
				continue;
			}

			$actual = static::$sequence[ $index ];

			PHPUnit::assertTrue(
				$expected->duration->equalTo( $actual ),
				sprintf(
					'Expected sleep duration of [%s] but actually slept for [%s].',
					static::describe( $expected->duration ),
					static::describe( $actual ),
				)
			);
		}
	}

	/**
	 * Assert that nothing slept.
	 */
	public static function assert_never_slept(): void {
		static::assert_slept_times( 0 );
	}

	/**
	 * Assert that no time was spent sleeping. Sleeps of zero length are allowed.
	 */
	public static function assert_insomniac(): void {
		if ( [] === static::$sequence ) {
			PHPUnit::assertEmpty( static::$sequence );
		}

		foreach ( static::$sequence as $duration ) {
			PHPUnit::assertSame(
				0,
				(int) $duration->total( 'microseconds' ),
				sprintf( 'Unexpected sleep duration of [%s] found.', static::describe( $duration ) )
			);
		}
	}

	/**
	 * Describe a duration for an assertion message.
	 *
	 * @param CarbonInterval $duration Duration.
	 */
	protected static function describe( CarbonInterval $duration ): string {
		return $duration->copy()->cascade()->forHumans(
			[
				'options'     => 0,
				'minimumUnit' => 'microsecond',
			]
		);
	}

	/**
	 * Set the duration, replacing any previous one.
	 *
	 * @param int|float|DateInterval $duration A number that needs a unit, or an interval.
	 */
	protected function duration( int|float|DateInterval $duration ): static {
		if ( ! $duration instanceof DateInterval ) {
			$this->duration = CarbonInterval::microseconds( 0 );
			$this->pending  = $duration;

			return $this;
		}

		$duration = CarbonInterval::instance( $duration );

		// A time in the past means there is nothing to wait for.
		$this->duration = $duration->total( 'microseconds' ) < 0 ? CarbonInterval::seconds( 0 ) : $duration;
		$this->pending  = null;

		return $this;
	}

	/**
	 * Sleep, or record the sleep when faking.
	 *
	 * @throws RuntimeException If the duration has no unit, or stray sleeping is prevented.
	 */
	protected function goodnight(): void {
		if ( $this->already_slept || ! $this->should_sleep ) {
			return;
		}

		if ( null !== $this->pending ) {
			throw new RuntimeException( 'Unknown duration unit.' );
		}

		if ( static::$fake ) {
			static::$sequence[] = $this->duration;

			if ( static::$sync_with_carbon ) {
				Carbon::set_test_now( Carbon::now()->add( $this->duration ) );
			}

			foreach ( static::$fake_sleep_callbacks as $callback ) {
				$callback( $this->duration );
			}

			return;
		}

		if ( static::$prevent_stray_sleeping ) {
			$this->should_sleep = false;

			throw new RuntimeException( "Attempted to sleep for [{$this->duration->total( 'milliseconds' )}ms] without faking." );
		}

		$remaining = $this->duration->copy();
		$seconds   = (int) $remaining->total( 'seconds' );
		$once      = [ true, false ];
		$while     = $this->while ?? static function () use ( &$once ): ?bool {
			return array_shift( $once );
		};

		while ( $while() ) {
			if ( $seconds > 0 ) {
				sleep( $seconds );

				$remaining = $remaining->subSeconds( $seconds );
			}

			$microseconds = (int) $remaining->total( 'microseconds' );

			if ( $microseconds > 0 ) {
				usleep( $microseconds );
			}
		}
	}

	/**
	 * Take the number waiting for a unit.
	 *
	 * @throws RuntimeException If there is no number.
	 */
	protected function pull_pending(): int|float {
		if ( null === $this->pending ) {
			$this->should_sleep = false;

			throw new RuntimeException( 'No duration specified.' );
		}

		$pending       = max( 0, $this->pending );
		$this->pending = null;

		return $pending;
	}
}
