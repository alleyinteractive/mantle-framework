<?php
/**
 * Middleware_Make_Command class file.
 *
 * @package Mantle
 */

namespace Mantle\Framework\Console\Generators;

use Mantle\Console\Attributes\Console_Command;
/**
 * Middleware Generator
 */
#[Console_Command( name: 'make:middleware', description: 'Generate a middleware class.' )]
class Middleware_Make_Command extends Stub_Generator_Command {
	/**
	 * The type of class being generated.
	 *
	 * @var string
	 */
	protected $type = 'Http\Middleware';

	/**
	 * Get the stub file for the generator.
	 */
	public function get_file_stub(): string {
		$filename = 'middleware.stub';

		return __DIR__ . '/stubs/' . $filename;
	}
}
