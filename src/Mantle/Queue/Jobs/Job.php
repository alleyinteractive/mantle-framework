<?php
/**
 * Job class file.
 *
 * @package Mantle
 */

namespace Mantle\Queue\Jobs;

use Mantle\Events\Call_Queued_Listener;
use Mantle\Queue\Attributes\RetryBackoff;
use Mantle\Support\Reflector;
use Throwable;

/**
 * Abstract Queue Worker Job
 *
 * Base class for provider-specific queue worker job classes.
 */
abstract class Job {
	/**
	 * Flag if the job failed.
	 */
	public bool $failed = false;

	/**
	 * Reserve the job for this worker immediately before it runs.
	 *
	 * @return bool False if the job should be skipped.
	 */
	public function reserve(): bool {
		return true;
	}

	/**
	 * Fire the queue job.
	 */
	abstract public function fire(): void;

	/**
	 * Get the queue job ID.
	 */
	abstract public function get_id(): mixed;

	/**
	 * Retrieve the stored job.
	 */
	abstract public function get_job(): mixed;

	/**
	 * Handle a failed job.
	 *
	 * @param Throwable $e
	 */
	abstract public function failed( Throwable $e ): void;

	/**
	 * Handle a completed job.
	 */
	abstract public function completed(): void;

	/**
	 * Retry a job with a specified delay.
	 *
	 * @param int $delay Delay in seconds.
	 */
	abstract public function retry( int $delay = 0 ): void;

	/**
	 * Delete a job from the queue.
	 */
	abstract public function delete(): void;

	/**
	 * Check if the job can be retried.
	 */
	abstract public function can_retry(): bool;

	/**
	 * Check if the job has failed.
	 */
	public function has_failed(): bool {
		return $this->failed;
	}

	/**
	 * Retrieve the retry backoff.
	 *
	 * @return int The retry backoff in seconds.
	 */
	public function get_retry_backoff(): int {
		return max( 0, $this->get_job_attribute( RetryBackoff::class )->seconds ?? 0 );
	}

	/**
	 * Retrieve an attribute from the stored job's class or its nearest parent that declares it.
	 *
	 * A queued event listener is configured by the attributes on the listener.
	 *
	 * @template TAttribute of object
	 *
	 * @param class-string<TAttribute> $attribute Attribute class name.
	 * @return TAttribute|null
	 */
	protected function get_job_attribute( string $attribute ): ?object {
		$job = $this->get_job();

		if ( ! is_object( $job ) ) {
			return null;
		}

		$class = $job instanceof Call_Queued_Listener ? $job->class : $job::class;

		return class_exists( $class ) ? Reflector::class_attribute( $class, $attribute ) : null;
	}
}
