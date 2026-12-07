<?php
/**
 * Route_Cache_Command class file.
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Framework\Console;

use Mantle\Console\Command;
use Mantle\Http\Routing\Route_Discovery;

/**
 * Cache the routes discovered from controller attributes.
 */
class Route_Cache_Command extends Command {
	/**
	 * The console command name.
	 *
	 * @var string
	 */
	protected $name = 'route:cache';

	/**
	 * Command Description.
	 *
	 * @var string
	 */
	protected $description = 'Cache the routes discovered from controller attributes.';

	/**
	 * Cache the discovered routes.
	 */
	public function handle(): int {
		if ( ! $this->container->bound( Route_Discovery::class ) ) {
			$this->error( 'Route discovery is not enabled. Pass "discover" to with_routing() to enable it.' );

			return Command::FAILURE;
		}

		$discovery = $this->container->make( Route_Discovery::class );
		$discovery->clear();
		$discovery->cache();

		$this->success( sprintf( 'Cached %d discovered routes.', count( $discovery->routes() ) ) );

		return Command::SUCCESS;
	}
}
