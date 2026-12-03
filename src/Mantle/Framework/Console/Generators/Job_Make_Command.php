<?php
/**
 * Job_Make_Command class file.
 *
 * @package Mantle
 */

namespace Mantle\Framework\Console\Generators;

use Mantle\Console\Attributes\Console_Command;
/**
 * Queueable Job Generator Command
 */
#[Console_Command( name: 'make:job', description: 'Generate a job.' )]
class Job_Make_Command extends Stub_Generator_Command {
	/**
	 * The type of class being generated.
	 *
	 * @var string
	 */
	protected $type = 'Jobs';

	/**
	 * Get the stub file for the generator.
	 */
	public function get_file_stub(): string {
		return __DIR__ . '/stubs/job.stub';
	}
}
