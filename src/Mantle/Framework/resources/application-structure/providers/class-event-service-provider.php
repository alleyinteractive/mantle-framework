<?php
/**
 * Event_Service_Provider class file.
 *
 * @package Mantle
 */

namespace App\Providers;

use Mantle\Framework\Providers\Event_Service_Provider as Service_Provider;
use Mantle\Events\Attributes\Listen;
use Mantle\Facade\Event;

/**
 * Event Service Provider
 *
 * Listen to WordPress or Mantle events with the #[Listen] attribute:
 *
 *   #[Listen( 'init', \App\Listeners\On_Boot::class )]
 *   #[Listen( Example_Event::class, \App\Listeners\Example_Listener::class, priority: 20 )]
 */
class Event_Service_Provider extends Service_Provider {
	/**
	 * Register any other events for your application.
	 */
	public function boot(): void {
		// ...
	}

	/**
	 * Flag if Mantle should discover events automatically.
	 * If removed, event discovery will be disabled.
	 */
	#[\Override]
	public function should_discover_events(): bool {
		return true;
	}
}
