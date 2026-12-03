<?php
/**
 * Clear_Cache_Command class file.
 *
 * @package Mantle
 */

namespace Mantle\Framework\Console;

use Mantle\Console\Attributes\Console_Command;
use Mantle\Console\Command;
use Mantle\Contracts\Application;

/**
 * Clear Cache Command
 */
#[Console_Command(
	name: 'cache:clear',
	description: 'Delete the local Mantle cache (not the WordPress object cache).',
)]
class Clear_Cache_Command extends Command {
	/**
	 * Flush Mantle's local cache.
	 */
	public function handle(): void {
		$files = glob( $this->container->get_cache_path() . '/*.php' );

		if ( ! $files ) {
			$this->info( 'No cache files found.' );
			return;
		}

		foreach ( $files as $file ) {
			$this->line( 'Deleting: ' . $this->colorize( $file, 'yellow' ) );

			try {
				unlink( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPressVIPMinimum.Functions.RestrictedFunctions.file_ops_unlink
			} catch ( \Throwable $e ) {
				$this->line( 'Error deleting: ' . $e->getMessage() );
			}
		}

		$this->success( 'All files deleted.' );
	}
}
