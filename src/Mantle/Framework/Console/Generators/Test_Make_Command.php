<?php
/**
 * Test_Make_Command class file.
 *
 * @package Mantle
 */

namespace Mantle\Framework\Console\Generators;

use Mantle\Console\Attributes\Console_Command;
/**
 * Test Case Generator
 */
#[Console_Command( name: 'make:test', description: 'Generate a test case.' )]
class Test_Make_Command extends Stub_Generator_Command {
	use With_PSR_4_File;

	/**
	 * The type of class being generated.
	 *
	 * @var string
	 */
	protected $type = 'Tests';

	/**
	 * Prefix for the file.
	 *
	 * @var string
	 */
	protected $prefix = '';

	/**
	 * Get the stub file for the generator.
	 */
	public function get_file_stub(): string {
		return __DIR__ . '/stubs/test.stub';
	}

	/**
	 * Get the base path for the generated folder.
	 */
	#[\Override]
	protected function get_base_path(): string {
		return base_path( '/' );
	}
}
