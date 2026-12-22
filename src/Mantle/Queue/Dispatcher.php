<?php
/**
 * Dispatcher class file.
 *
 * @package Mantle
 */

namespace Mantle\Queue;

use Mantle\Contracts\Application;
use Mantle\Contracts\Queue\Can_Queue;
use Mantle\Contracts\Queue\Queue_Manager;
use Mantle\Events\Call_Queued_Listener;
use Mantle\Queue\Attributes\RetryBackoff;
use Mantle\Queue\Attributes\Timeout;
use Mantle\Queue\Attributes\Tries;
use Mantle\Queue\Events\Job_Queued;
use Mantle\Support\Reflector;

/**
 * Queue Dispatcher
 *
 * Executes jobs from the queue.
 */
class Dispatcher {
	/**
	 * Constructor.
	 *
	 * @param Application $container Container instance.
	 */
	public function __construct( protected Application $container ) {}

	/**
	 * Dispatch the job to the queue.
	 *
	 * @param mixed $job Job instance.
	 */
	public function dispatch( mixed $job ): void {
		if ( ! $this->should_command_be_queued( $job ) ) {
			$this->dispatch_now( $job );

			return;
		}

		$this->report_ignored_properties( $job );

		/**
		 * Provider instance.
		 *
		 * @var \Mantle\Contracts\Queue\Provider
		 */
		$provider = $this->container->make( Queue_Manager::class )->get_provider();

		// Send the job to the queue.
		$provider->push( $job );

		// Dispatch the job queued event.
		$this->container['events']->dispatch(
			new Job_Queued( $provider, $job ),
		);
	}

	/**
	 * Dispatch the job after sending the given response.
	 *
	 * @param mixed $job Job instance.
	 */
	public function dispatch_after_response( mixed $job ): void {
		$this->container->terminating( fn () => $this->dispatch_now( $job ) );
	}

	/**
	 * Dispatch a job in the current process.
	 *
	 * @param object|class-string $job Job instance.
	 */
	public function dispatch_now( mixed $job ): void {
		$this->container->call( [ $job, 'handle' ] );
	}

	/**
	 * Check if the command should be queued.
	 *
	 * @param mixed $job Job instance.
	 */
	protected function should_command_be_queued( $job ): bool {
		return $job instanceof Can_Queue;
	}

	/**
	 * Report properties that configured a job before 2.0 and have no matching attribute.
	 *
	 * @param object $job Job instance.
	 */
	protected function report_ignored_properties( object $job ): void {
		$class = $job instanceof Call_Queued_Listener ? $job->class : $job::class;

		if ( ! class_exists( $class ) ) {
			return;
		}

		$replacements = [
			'tries'         => Tries::class,
			'retry_backoff' => RetryBackoff::class,
			'timeout'       => Timeout::class,
		];

		foreach ( $replacements as $property => $attribute ) {
			if ( property_exists( $class, $property ) && null === Reflector::class_attribute( $class, $attribute ) ) {
				_doing_it_wrong(
					esc_html( "{$class}::\${$property}" ),
					esc_html( "The property no longer configures the queued job. Use the #[{$attribute}] attribute instead." ),
					'2.0.0',
				);
			}
		}
	}
}
