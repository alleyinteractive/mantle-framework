<?php
/**
 * Config_Clear_Command class file.
 *
 * @package Mantle
 */

namespace Mantle\Framework\Console;

use Mantle\Console\Attributes\Console_Command;
use LogicException;
use Mantle\Contracts\Application;
use Mantle\Console\Command;
use Mantle\Filesystem\Filesystem;
use Mantle\Framework\Events\Events_Manifest;

/**
 * Store the event cache.
 */
#[Console_Command( name: 'event:cache', description: 'Cache the currently registered events.' )]
class Event_Cache_Command extends Command {
	/**
	 * Flush Mantle's local cache.
	 *
	 * @throws LogicException Thrown on error writing config file.
	 */
	public function handle(): void {
		$this->call( 'mantle event:clear' );

		$this->container[ Events_Manifest::class ]->build();

		$this->log( 'Events cached cached successfully!' );
	}
}
