<?php
namespace Mantle\Tests\Concerns;

use Mantle\Console\Attributes\Console_Command;
use Mantle\Console\Command;
use Mantle\Facade\Console;
use Mantle\Testing\FrameworkTestCase;
use PHPUnit\Framework\Attributes\Group;

#[Group( 'testing' )]
class InteractsWithConsoleTest extends FrameworkTestCase {
	protected function setUp(): void {
		parent::setUp();

		// Manually bind the console kernel if it's not bound already.
		$app = app();

		if ( ! isset( $app[ \Mantle\Contracts\Console\Kernel::class ] ) ) {
			$app[ \Mantle\Contracts\Console\Kernel::class ] = $app->make(
				\Mantle\Framework\Console\Kernel::class,
			);
		}
	}

	public function test_list_command(): void {
		$this->command( 'wp mantle list' )
			->assertOutputContains( 'Available commands' )
			->assertOutputNotContains( 'Available nonsense' )
			->assertOk();
	}

	public function test_command_failure(): void {
		Console::command( 'fail', fn () => $this->fail() );

		$this->command( 'wp mantle fail' )
			->assertOutputContains( 'Command manually failed' )
			->assertFailed();

		Console::command( 'fail:message', fn () => $this->fail( 'With message' ) );

		$this->command( 'wp mantle fail:message' )
			->assertOutputContains( 'With message' )
			->assertFailed();
	}

	public function test_closure_command(): void {
		Console::command( 'hello-world', fn () => $this->info( 'Hello World' ) )
			->describe( 'Command description' );

		$this->command( 'wp mantle hello-world' )
			->assertOutputContains( 'Hello World' )
			->assertOk();

		$this->command( 'wp mantle list' )->assertOutputContains( 'Command description' );
	}

	public function test_closure_command_input(): void {
		Console::command( 'hello {name}', function ( $name ) {
			$this->info( "Hello {$name}" );
		} );

		$this->command( 'wp mantle hello', [ 'name' => 'john' ] )
			->assertOutputContains( 'Hello john' )
			->assertOk();
	}

	public function test_class_command(): void {
		$command = new #[Console_Command( 'test:class-command' )] class() extends Command {
			public function __invoke(): void {
				$this->info( 'Hello World' );
			}
		};

		Console::register( $command::class );

		$this->command( 'wp mantle test:class-command' )
			->assertOutputContains( 'Hello World' )
			->assertOk();
	}

	public function test_wp_cli_command(): void {
		$this->markTestSkipped( 'WP-CLI commands are not supported yet.' );
	}
}
