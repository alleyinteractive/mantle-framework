<?php
/**
 * View_Clear_Command class file.
 *
 * @package Mantle
 */

namespace Mantle\Framework\Console;

use Mantle\Console\Attributes\Console_Command;
use Mantle\Console\Command;
use Mantle\Filesystem\Filesystem;

/**
 * Command to clear the compiled views.
 */
#[Console_Command( name: 'view:clear', description: 'Clear the compiled views.' )]
class View_Clear_Command extends Command {
	/**
	 * View Clear Command.
	 *
	 * @param Filesystem $files Filesystem.
	 */
	public function handle( Filesystem $files ): int {
		$path = config( 'view.compiled' );

		if ( ! $path ) {
			$this->error( 'View path not found.' );
			return Command::FAILURE;
		}

		foreach ( $files->glob( "{$path}/*" ) as $file ) {
			$files->delete( $file );
		}

		$this->success( 'Compiled views cleared.' );

		return Command::SUCCESS;
	}
}
