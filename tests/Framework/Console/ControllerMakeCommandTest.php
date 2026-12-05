<?php
namespace Mantle\Tests\Framework\Console;

use Mantle\Application\Application;
use Mantle\Config\Repository;
use Mantle\Framework\Console\Generators\Controller_Make_Command;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;

class ControllerMakeCommandTest extends TestCase {
	public function test_it_generates_a_controller_with_an_attribute_route(): void {
		$generated = $this->generate( [ 'name' => 'Featured_Book_Controller' ] );

		$this->assertStringContainsString( 'use Mantle\Http\Attributes\Get;', $generated );
		$this->assertStringContainsString( "#[Get('/featured-book')]", $generated );
		$this->assertStringContainsString( 'public function index()', $generated );
	}

	public function test_it_generates_an_invokable_controller_with_an_attribute_route(): void {
		$generated = $this->generate( [ 'name' => 'Book_Controller', '--invokable' => true ] );

		$this->assertStringContainsString( "#[Get('/book')]", $generated );
		$this->assertStringContainsString( 'public function __invoke( Request $request )', $generated );
	}

	public function test_entity_controllers_are_left_to_the_entity_router(): void {
		$generated = $this->generate( [ 'name' => 'Post_Controller', '--entity' => true ] );

		$this->assertStringNotContainsString( 'Mantle\Http\Attributes', $generated );
	}

	/**
	 * @param array<string, mixed> $input
	 */
	protected function generate( array $input ): string {
		$app = new Application( __DIR__ );
		$app->instance( 'config', new Repository( [ 'app' => [ 'namespace' => 'App' ] ] ) );

		$command = new Testable_Controller_Make_Command( $app );
		$command->set_input( new ArrayInput( $input, $command->getDefinition() ) );

		return $command->get_generated_class( $input['name'] );
	}
}

class Testable_Controller_Make_Command extends Controller_Make_Command {
	public function __construct( Application $app ) {
		parent::__construct();

		$this->container = $app;
	}
}
