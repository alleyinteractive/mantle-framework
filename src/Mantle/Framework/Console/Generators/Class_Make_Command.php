<?php
/**
 * Class_Make_Command class file.
 *
 * @package Mantle
 */

namespace Mantle\Framework\Console\Generators;

use Mantle\Console\Attributes\Console_Command;
use Mantle\Support\Str;
use Nette\PhpGenerator\PhpFile;

/**
 * Class Make Generator
 */
#[Console_Command( name: 'make:class', description: 'Generate a class.' )]
class Class_Make_Command extends Generator_Command {
	/**
	 * The type of class being generated.
	 *
	 * @var string
	 */
	protected $type = '';

	/**
	 * Build the generated file.
	 *
	 * @param string $name Class name to generate.
	 */
	public function get_generated_class( string $name ): string {
		$class_name     = $this->get_class_name( $name );
		$namespace_name = Str::untrailing_slash( str_replace( '\\\\', '\\', $this->get_namespace( $name ) ) );

		$file = new PhpFile();

		$file
			->addComment( "{$class_name} class file.\n\n@package {$namespace_name}" )
			->addNamespace( $namespace_name )
			->addClass( $class_name )
			->addComment( "{$class_name} class." );

		return ( new Printer() )->printFile( $file );
	}

	/**
	 * Command synopsis.
	 *
	 * @param string $name Class name.
	 */
	public function complete_synopsis( string $name ): void {
		$this->log(
			PHP_EOL . sprintf(
				'Class created [%s\%s]',
				$this->get_namespace( $name ),
				$this->get_class_name( $name )
			)
		);
	}
}
