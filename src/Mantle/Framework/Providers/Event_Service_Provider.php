<?php
/**
 * Event_Service_Provider class file.
 *
 * @package Mantle
 */

namespace Mantle\Framework\Providers;

use Mantle\Contracts\Application;
use Mantle\Contracts\Support\Isolated_Service_Provider;
use Mantle\Events\Attributes\Listen;
use Mantle\Events\Dispatcher;
use Mantle\Support\Service_Provider;
use Mantle\Facade\Event;
use Mantle\Framework\Events\Discover_Events;
use Mantle\Framework\Events\Events_Manifest;
use Mantle\Support\Reflector;

use function Mantle\Support\Helpers\collect;

/**
 * Event Service Provider
 *
 * Extended by the application.
 */
abstract class Event_Service_Provider extends Service_Provider implements Isolated_Service_Provider {
	/**
	 * Register the application's event listeners.
	 */
	public function register(): void {
		$this->report_removed_listen_support();

		$this->app->singleton(
			Events_Manifest::class,
			static fn ( Application $app ) => new Events_Manifest( $app->get_cached_events_path() ),
		);

		$this->app->booting(
			function (): void {
				$events = $this->get_events();
				foreach ( $events as $event => $listeners ) {
					foreach ( $listeners as $listener ) {
						[ $listener, $priority ] = $this->parse_listener( $listener );

						Event::listen( $event, $listener, $priority );
					}
				}

				// todo: add event subscribers.
			}
		);
	}

	/**
	 * Report a `$listen` property or `get_listen()` method, which stopped registering listeners in 2.0.
	 */
	private function report_removed_listen_support(): void {
		$removed = array_filter( [
			property_exists( $this, 'listen' ) ? '$listen' : null,
			method_exists( $this, 'get_listen' ) ? 'get_listen()' : null,
		] );

		foreach ( $removed as $member ) {
			_doing_it_wrong(
				esc_html( static::class . "::{$member}" ),
				esc_html( 'Its listeners are not registered. Use the #[' . Listen::class . '] attribute on the provider instead.' ),
				'2.0.0',
			);
		}
	}

	/**
	 * Get discovered events and listeners for the application.
	 *
	 * @return array<string, array<string|array<string>>>
	 */
	public function get_events(): array {
		if ( $this->app->is_events_cached() ) {
			$this->app['log']->info( 'Using cached events' );

			return $this->app[ Events_Manifest::class ]->events();
		}

		return array_merge_recursive(
			$this->get_discovered_events(),
			$this->get_attribute_listeners(),
		);
	}

	/**
	 * Get discovered events for the application.
	 *
	 * @return array<string, array<string|array<string>>>
	 */
	protected function get_discovered_events(): array {
		return $this->should_discover_events()
			? $this->discover_events()
			: [];
	}

	/**
	 * Discover events and listeners for the application.
	 *
	 * @return array<string, array<string|array<string>>>
	 */
	protected function discover_events(): array {
		return collect( $this->discover_events_within() )
			->reject( static fn ( $dir ) => ! is_dir( $dir ) )
			->reduce(
				fn ( array $discovered, string $directory ) => array_merge_recursive(
					$discovered,
					Discover_Events::within( $directory, $this->app->get_base_path() )
				),
				[]
			);
	}

	/**
	 * Get the listeners registered with #[Listen] on the provider and its parents.
	 *
	 * @return array<string, list<array{0: string|array{0: class-string, 1: string}, 1: int}>>
	 */
	private function get_attribute_listeners(): array {
		$listeners = [];

		foreach ( Reflector::class_attributes( $this, Listen::class ) as $listen ) {
			$listeners[ $listen->event ][] = [ $listen->listener, $listen->priority ];
		}

		return $listeners;
	}

	/**
	 * Flag if Mantle should discover events automatically.
	 */
	public function should_discover_events(): bool {
		return false;
	}

	/**
	 * Get the listener directories that should be used to discover events.
	 *
	 * @return string[]
	 */
	protected function discover_events_within() {
		return [
			$this->app->get_app_path( 'listeners' ),
		];
	}

	/**
	 * Parse an event listener.
	 *
	 * @param mixed $listener Event listener, optionally an array with a listener
	 *                        and priority.
	 * @return array{0: mixed, 1: int}
	 */
	protected function parse_listener( $listener ): array {
		// Support the listener being an array of listener and action priority.
		if ( is_array( $listener ) && isset( $listener[1] ) && is_numeric( $listener[1] ) ) {
			[ $listener, $priority ] = $listener;
		}

		return [ $listener, $priority ?? 10 ];
	}
}
