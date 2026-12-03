<?php
/**
 * Provider class file.
 *
 * @package Mantle
 */

namespace Mantle\Queue;

use Carbon\Carbon;
use DateTimeInterface;
use Mantle\Contracts\Application;
use Mantle\Contracts\Queue\Provider as Contract;
use Mantle\Contracts\Queue\Queue_Manager;
use Mantle\Database\Query\Builder;
use Mantle\Queue\Events\Job_Failed;
use Mantle\Queue\Jobs\Status;
use Mantle\Support\Collection;
use RuntimeException;
use Throwable;

/**
 * WordPress Cron Queue Provider
 */
class Database_Queue_Provider implements Contract {
	use Concerns\Database_Queue_Schema;

	/**
	 * The name of the provider.
	 *
	 * @var string
	 */
	public const NAME = 'wordpress';

	/**
	 * Queue of cron jobs to process.
	 *
	 * @var array<int, array<mixed>>
	 */
	protected static $pending_queue = [];

	/**
	 * Process the pending queue items that were added before `init`.
	 */
	public static function process_pending_queue(): void {
		if ( empty( static::$pending_queue ) ) {
			return;
		}

		$pending               = static::$pending_queue;
		static::$pending_queue = [];

		$manager = app( Queue_Manager::class );

		if ( $manager instanceof Queue_Manager ) {
			$provider = $manager->get_provider();

			foreach ( $pending as $args ) {
				$provider->push( ...$args );
			}
		}
	}

	/**
	 * Constructor
	 *
	 * @param Application $app Application instance.
	 */
	public function __construct( protected Application $app ) {}

	/**
	 * Push a job to the queue.
	 *
	 * @todo Add unique ID support to prevent duplicate jobs.
	 *
	 * @throws RuntimeException Thrown on error inserting the job into the database.
	 *
	 * @param mixed       $job Job instance.
	 * @param string|null $queue Queue name, optional.
	 */
	public function push( mixed $job, ?string $queue = null ): bool {
		// Account for adding to the queue before 'init'.
		if ( ! \did_action( 'init' ) ) {
			static::$pending_queue[] = func_get_args();

			return true;
		}

		// A site reached through switch_to_blog() may not have booted the framework since the table was added.
		if ( is_multisite() ) {
			$this->create_tables();
		}

		// Resolve the queue and scheduled date from the job before it is
		// serialized, otherwise the property reads would be against a string.
		$queue ??= $job->queue ?? 'default';
		$now     = now( 'UTC' )->toDateTimeString();
		$date    = match ( true ) {
			isset( $job->delay ) && $job->delay instanceof DateTimeInterface => Carbon::instance( $job->delay )->setTimezone( 'UTC' )->toDateTimeString(),
			isset( $job->delay ) && is_int( $job->delay ) => now( 'UTC' )->addSeconds( $job->delay )->toDateTimeString(),
			default => $now,
		};

		$object = new Jobs\Database_Job_Record( [
			'action'             => maybe_serialize( $job ),
			'type'               => get_debug_type( $job ),
			'available_at_gmt'   => $date,
			'created_date_gmt'   => $now,
			'queue'              => $queue,
			'scheduled_date_gmt' => $date,
		] );

		return $object->save();
	}

	/**
	 * Get the next set of job(s) in the queue.
	 *
	 * Candidate jobs are over-fetched and then claimed one at a time with an
	 * atomic, status-guarded UPDATE so that concurrent workers can never pop the
	 * same job twice. Jobs left in the running state by a crashed worker are
	 * reclaimed once their lock has expired.
	 *
	 * @todo Review the return types and consider adding a generic.
	 *
	 * @param string $queue Queue name.
	 * @param int    $count Number of items to fetch.
	 * @return Collection<int, \Mantle\Queue\Jobs\Database_Job>
	 * @phpstan-ignore method.childReturnType
	 */
	public function pop( ?string $queue = null, int $count = 1 ): Collection {
		$max_concurrent_batches = max( 1, (int) $this->app->make( Database_Scheduler::class )->get_configuration_value( 'max_concurrent_batches', $queue, 1 ) );

		$candidates = $this->query( $queue )
			// Consider pending jobs as well as running jobs whose lock has expired
			// (i.e. left behind by a crashed worker). Currently-locked running jobs
			// keep their lock time in the future and are excluded below.
			->whereIn( 'status', [ Status::PENDING->value, Status::RUNNING->value ] )
			// Filter out jobs that are not scheduled to run yet or are still locked.
			->where_raw( 'available_at_gmt', '<=', now( 'UTC' )->toDateTimeString() )
			// Over-fetch relative to the batch size so that we still have enough
			// candidates left after any are claimed by a concurrent worker.
			->take( $count * $max_concurrent_batches )
			->get();

		$claimed = new Collection();

		foreach ( $candidates as $candidate ) {
			if ( $claimed->count() >= $count ) {
				break;
			}

			$job = $candidate->job();

			// Atomically claim the job, skipping it if another worker won the race.
			if ( ! $candidate->claim( now( 'UTC' )->addSeconds( $job->get_timeout() ) ) ) {
				continue;
			}

			// A job reclaimed after crashing its worker has used up an attempt without
			// recording a failure, so fail it once it runs out of tries.
			if ( $candidate->attempts >= $job->get_max_attempts() ) {
				$exception = new RuntimeException( 'Job exceeded its maximum attempts without completing.' );

				$job->failed( $exception );

				// Run_Start has not fired yet, so nothing would wake the queue to recover the jobs already claimed.
				try {
					$this->app['events']->dispatch( new Job_Failed( $this, $job, $exception ) );
				} catch ( Throwable $listener_exception ) {
					Jobs\Database_Job::report( $listener_exception );
				}

				continue;
			}

			$claimed->push( $job );
		}

		return $claimed;
	}

	/**
	 * Retrieve the number of pending and running jobs in the queue.
	 *
	 * @param string|null $queue Queue name, optional.
	 */
	public function size( ?string $queue = null ): int {
		return $this->query( $queue )
			->whereIn( 'status', [ Status::PENDING->value, Status::RUNNING->value ] )
			->count();
	}

	/**
	 * Retrieve the number of jobs that a worker could claim right now.
	 *
	 * Includes running jobs whose lock has expired after their worker crashed.
	 *
	 * @param string|null $queue Queue name, optional.
	 */
	public function available_size( ?string $queue = null ): int {
		return $this->query( $queue )
			->whereIn( 'status', [ Status::PENDING->value, Status::RUNNING->value ] )
			->where_raw( 'available_at_gmt', '<=', now( 'UTC' )->toDateTimeString() )
			->count();
	}

	/**
	 * Retrieve the time the earliest lock on a running job in the queue expires, if any.
	 *
	 * @param string|null $queue Queue name, optional.
	 */
	public function next_lock_expiry( ?string $queue = null ): ?Carbon {
		$record = Jobs\Database_Job_Record::query()
			->where( 'queue', $queue ?? 'default' )
			->where( 'status', Status::RUNNING->value )
			->order_by( 'available_at_gmt', 'asc' )
			->first();

		return $record instanceof Jobs\Database_Job_Record ? Carbon::parse( $record->available_at_gmt, 'UTC' ) : null;
	}

	/**
	 * Retrieve the time the next job in the queue becomes available, if any.
	 *
	 * @param string|null $queue Queue name, optional.
	 */
	public function next_available_at( ?string $queue = null ): ?Carbon {
		$record = Jobs\Database_Job_Record::query()
			->where( 'queue', $queue ?? 'default' )
			->whereIn( 'status', [ Status::PENDING->value, Status::RUNNING->value ] )
			->order_by( 'available_at_gmt', 'asc' )
			->first();

		return $record ? Carbon::parse( $record->available_at_gmt, 'UTC' ) : null;
	}

	/**
	 * Retrieve the number of pending jobs in the queue.
	 *
	 * @param string|null $queue Queue name, optional.
	 * @param string|null $type  Only count jobs of this type (class name), optional.
	 */
	public function pending_size( ?string $queue = null, ?string $type = null ): int {
		return $this->query( $queue )
			->where( 'status', Status::PENDING->value )
			->when( $type, static fn ( $query ) => $query->where( 'type', $type ) )
			->count();
	}

	/**
	 * Construct the query builder for the queue.
	 *
	 * @param string|null $queue Queue name, optional.
	 * @return Builder<Jobs\Database_Job_Record>
	 */
	protected function query( ?string $queue = null ): Builder {
		return Jobs\Database_Job_Record::query()
			->where( 'queue', $queue ?? 'default' )
			->order_by( 'scheduled_date_gmt', 'asc' );
	}

	/**
	 * Check if a job is in the queue.
	 *
	 * Note: This does not handle delayed jobs well as you will be comparing
	 * serialized values.
	 *
	 * @param object $job Job instance.
	 * @param string $queue Queue to compare against.
	 */
	public function in_queue( mixed $job, ?string $queue = null ): bool {
		return Jobs\Database_Job_Record::query()
			->when(
				$queue,
				static fn ( $query ) => $query->where( 'queue', $queue )
			)
			->where( 'type', get_debug_type( $job ) )
			->where( 'action', maybe_serialize( $job ) )
			->where( 'status', Status::PENDING->value )
			->exists();
	}
}
