<?php
/**
 * Call_Queued_Listener class file.
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Events;

use DateTimeInterface;
use Mantle\Container\Container;
use Mantle\Contracts\Queue\Can_Queue;
use Mantle\Contracts\Queue\Job;
use Throwable;

/**
 * Queue job that runs a class-based event listener with the event payload.
 */
class Call_Queued_Listener implements Can_Queue, Job {
	/**
	 * The name of the queue the job should be sent to.
	 */
	public string $queue;

	/**
	 * The delay before the job will be run.
	 */
	public int|DateTimeInterface $delay;

	/**
	 * The number of times the job may be attempted.
	 */
	public int $tries;

	/**
	 * The number of seconds to wait before retrying a failed job.
	 */
	public int $retry_backoff;

	/**
	 * The number of seconds the job may run before its lock expires.
	 */
	public int $timeout;

	/**
	 * Constructor.
	 *
	 * @param class-string $class Listener class name.
	 * @param string       $method Listener method to call.
	 * @param array<mixed> $data Event payload passed to the listener.
	 */
	public function __construct(
		public string $class,
		public string $method,
		public array $data,
	) {}

	/**
	 * Resolve the listener from the container and call it with the payload.
	 */
	public function handle(): void {
		$container = Container::get_instance();
		$callback  = [ $container->make( $this->class ), $this->method ];
		$events    = $container->bound( 'events' ) ? $container->make( 'events' ) : null;

		if ( $events instanceof Dispatcher && is_callable( $callback ) ) {
			$events->make_listener( $callback )( ...array_values( $this->data ) );

			return;
		}

		$callback( ...array_values( $this->data ) ); // @phpstan-ignore callable.nonCallable
	}

	/**
	 * Pass a job failure on to the listener's `failed()` method, if it has one.
	 *
	 * @param Throwable $e Exception that failed the job.
	 */
	public function failed( Throwable $e ): void {
		$listener = Container::get_instance()->make( $this->class );

		if ( is_object( $listener ) && method_exists( $listener, 'failed' ) ) {
			$listener->failed( ...[ ...array_values( $this->data ), $e ] );
		}
	}

	/**
	 * Get a display name for the job.
	 */
	public function get_id(): string {
		return $this->class . '@' . $this->method;
	}
}
