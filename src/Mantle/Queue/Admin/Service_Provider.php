<?php
/**
 * Service_Provider class file.
 *
 * @package Mantle
 */

namespace Mantle\Queue\Admin;

use Mantle\Support\Attributes\Action;
use Mantle\Support\Service_Provider as Base_Service_Provider;

/**
 * Queue Admin Service Provider
 *
 * Provides a UI for displaying the queue.
 */
class Service_Provider extends Base_Service_Provider {
	/**
	 * Register the admin submenu page.
	 */
	#[Action( 'admin_menu' )]
	public function register_admin_page(): void {
		$hook = add_submenu_page(
			'tools.php',
			__( 'Mantle Queue', 'mantle' ),
			__( 'Mantle Queue', 'mantle' ),
			/**
			 * Filter the capability required to view the queue admin page.
			 *
			 * @param string $capability The capability required to view the queue admin page.
			 */
			apply_filters( 'mantle_queue_admin_capability', 'manage_options' ),
			'mantle-queue',
			[ $this, 'render_admin_page' ],
		);

		if ( $hook ) {
			add_action( "load-{$hook}", static fn () => ( new Queue_Job_Admin_Page() )->handle_action() );
		}
	}

	/**
	 * Render the admin page.
	 */
	public function render_admin_page(): void {
		( new Queue_Job_Admin_Page() )->render();
	}
}
