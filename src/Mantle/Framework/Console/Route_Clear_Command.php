<?php
/**
 * Route_Clear_Command class file.
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Framework\Console;

use Mantle\Console\Command;
use Mantle\Filesystem\Filesystem;
use Mantle\Http\Routing\Route_Discovery;

/**
 * Clear the cache of routes discovered from controller attributes.
 */
class Route_Clear_Command extends Command {
	/**
	 * The console command name.
	 *
	 * @var string
	 */
	protected $name = 'route:clear';

	/**
	 * Command Description.
	 *
	 * @var string
	 */
	protected $description = 'Clear the cache of routes discovered from controller attributes.';

	/**
	 * Delete the route cache file.
	 *
	 * @param Filesystem $filesystem Filesystem instance.
	 */
	public function handle( Filesystem $filesystem ): void {
		if ( $this->container->bound( Route_Discovery::class ) ) {
			$this->container->make( Route_Discovery::class )->clear();
		} else {
			$filesystem->delete( $this->container->get_cached_routes_path() );
		}

		$this->success( 'Route cache cleared.' );
	}
}
