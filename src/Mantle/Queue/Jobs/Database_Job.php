<?php
/**
 * Queue_Job class file.
 *
 * @package Mantle
 */

namespace Mantle\Queue\Jobs;

use Mantle\Application\Application;
use Mantle\Container\Container;
use Mantle\Contracts\Exceptions\Handler as ExceptionHandler;
use Mantle\Contracts\Queue\Job as JobContract;
use Mantle\Queue\Attributes\Timeout;
use Mantle\Queue\Attributes\Tries;
use Mantle\Queue\Closure_Job;
use Mantle\Queue\Database_Queue_Provider;
use Mantle\Queue\Events\Job_Queued;
use Mantle\Queue\Database_Event;
use RuntimeException;
use Throwable;

/**
 * WordPress Cron Queue Job
 *
 * Class to perform the actual queue job from the data stored in the queue
 * record from the database.
 */
class Database_Job extends Job {

	/**
	 * Flag if the job failed.
	 */
	public bool $failed = false;

	/**
	 * The unserialized job, resolved on first use.
	 */
	protected mixed $job = null;

	/**
	 * Flag if the job has been unserialized.
	 */
	protected bool $job_resolved = false;

	/**
	 * Constructor.
	 *
	 * @param Database_Job_Record $model The queue record.
	 */
	public function __construct( protected Database_Job_Record $model ) {}

	/**
	 * Fire the job.
	 *
	 * @throws RuntimeException If the stored job cannot be run.
	 */
	public function fire(): void {
		$this->model->log_event( Database_Event::STARTING );

		$job = $this->get_job();

		// Check if the job has a method called 'handle'.
		if ( $job instanceof JobContract || ( is_object( $job ) && method_exists( $job, 'handle' ) ) ) {
			$job->handle();
		} elseif ( is_callable( $job ) ) {
			$job();
		} else {
			throw new RuntimeException( sprintf( 'Unable to run queued job of type [%s]. Its class may no longer exist.', $this->model->type ) );
		}

		$this->model->log_event( Database_Event::FINISHED );
	}

	/**
	 * Confirm this worker still owns the job and extend its lock before it runs.
	 *
	 * Jobs are claimed in batches, so a job late in a long batch may have had its
	 * lock expire and been picked up by another worker.
	 */
	public function reserve(): bool {
		return $this->model->start_attempt( now( 'UTC' )->addSeconds( $this->get_timeout() ) );
	}

	/**
	 * Retrieve how long the job is locked for while it runs, in seconds.
	 */
	public function get_timeout(): int {
		return max( 1, $this->get_job_attribute( Timeout::class )->seconds ?? 600 );
	}

	/**
	 * Get the queue job ID.
	 */
	public function get_id(): string {
		$job = $this->get_job();

		return (string) match ( true ) {
			$job instanceof Closure_Job => $job->get_id(),
			is_object( $job ) => $job::class,
			null === $job => $this->model->type,
			default => $this->model->id,
		};
	}

	/**
	 * Handle a failed queue job.
	 *
	 * @param Throwable $e Exception thrown.
	 */
	public function failed( Throwable $e ): void {
		$this->failed = true;

		$job = $this->get_job();

		// Attempts are counted when the job is claimed. If the job has exceeded the maximum number of attempts, set the status to
		// failed. Otherwise, it will be retried.
		if ( $this->model->attempts >= $this->get_max_attempts() ) {
			$this->model->status = Status::FAILED->value;
		}

		$this->model->save();

		$this->model->log_event( Database_Event::FAILED, [
			'exception' => $e::class,
			'message'   => $e->getMessage(),
			'trace'     => explode( "\n", $e->getTraceAsString() ),
		] );

		if ( ! is_object( $job ) || ! method_exists( $job, 'failed' ) ) {
			return;
		}

		// A throwing handler would abort the rest of the worker's batch and strand the jobs it claimed.
		try {
			$job->failed( $e );
		} catch ( Throwable $handler_exception ) {
			$this->model->log_event( Database_Event::FAILED, [
				'exception' => $handler_exception::class,
				'message'   => "The job's failed() handler threw: " . $handler_exception->getMessage(),
			] );

			static::report( $handler_exception );
		}
	}

	/**
	 * Report an exception to the application's exception handler, if one is registered.
	 *
	 * @param Throwable $e Exception to report.
	 */
	public static function report( Throwable $e ): void {
		$app = Container::get_instance();

		if ( $app->bound( ExceptionHandler::class ) ) {
			$app->make( ExceptionHandler::class )->report( $e );
		}
	}

	/**
	 * Handle a completed job.
	 */
	public function completed(): void {
		$this->model->save( [
			'status' => Status::COMPLETED->value,
		] );

		$job = $this->get_job();

		if ( is_object( $job ) && method_exists( $job, 'completed' ) ) {
			$job->completed();
		}
	}

	/**
	 * Delete the job from the queue.
	 */
	public function delete(): void {
		$this->model->delete( true );
	}

	/**
	 * Check if the job can be retried.
	 */
	public function can_retry(): bool {
		return $this->has_failed() && $this->model->attempts < $this->get_max_attempts();
	}

	/**
	 * Retrieve the maximum number of times the job may be attempted.
	 */
	public function get_max_attempts(): int {
		return max( 1, $this->get_job_attribute( Tries::class )->tries ?? 1 );
	}

	/**
	 * Retry a job with a specified delay.
	 *
	 * @param int $delay Delay in seconds.
	 */
	public function retry( int $delay = 0 ): void {
		$this->model->log_event( Database_Event::RETRYING, [ 'delay' => $delay ] );

		$this->model->save( [
			'status'           => Status::PENDING->value,
			'available_at_gmt' => now( 'UTC' )->addSeconds( $delay )->toDateTimeString(),
		] );

		$app = Application::get_instance();

		// Dispatch the job queued event.
		$app['events']->dispatch(
			new Job_Queued(
				$app->make( Database_Queue_Provider::class ),
				$this->get_job(),
				$this->model->queue,
			),
		);
	}

	/**
	 * Retrieve the stored job.
	 */
	public function get_job(): mixed {
		if ( ! $this->job_resolved ) {
			$job = maybe_unserialize( $this->model->action );

			// A job whose class no longer exists unserializes to an object that errors on any method call or property read.
			$this->job          = $job instanceof \__PHP_Incomplete_Class ? null : $job;
			$this->job_resolved = true;
		}

		return $this->job;
	}
}
