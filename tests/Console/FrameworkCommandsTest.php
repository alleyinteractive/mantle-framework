<?php

declare(strict_types=1);

namespace Mantle\Tests\Console;

use Mantle\Console\Attributes\Console_Command;
use Mantle\Console\Closure_Command;
use Mantle\Console\Command;
use Mantle\Support\Reflector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;

class FrameworkCommandsTest extends TestCase {
	/**
	 * @param class-string $class
	 */
	#[DataProvider( 'framework_commands' )]
	public function test_framework_command_is_configured_with_an_attribute( string $class ): void {
		$configured = array_filter(
			Reflector::class_attributes( $class, Console_Command::class ),
			fn ( Console_Command $attribute ): bool => ! empty( $attribute->name ),
		);

		$this->assertNotEmpty( $configured, "{$class} is missing a #[Console_Command] attribute." );
	}

	/**
	 * @return array<string, array{class-string}>
	 */
	public static function framework_commands(): array {
		$commands = [];
		$root     = dirname( __DIR__, 2 ) . '/src/Mantle/';

		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root ) ) as $file ) {
			if ( ! str_ends_with( $file->getFilename(), '_Command.php' ) ) {
				continue;
			}

			$class = 'Mantle\\' . str_replace( [ $root, '/', '.php' ], [ '', '\\', '' ], $file->getPathname() );

			if ( ! class_exists( $class ) || ! is_subclass_of( $class, Command::class ) || Closure_Command::class === $class ) {
				continue;
			}

			if ( ( new ReflectionClass( $class ) )->isAbstract() ) {
				continue;
			}

			$commands[ $class ] = [ $class ];
		}

		return $commands;
	}
}
