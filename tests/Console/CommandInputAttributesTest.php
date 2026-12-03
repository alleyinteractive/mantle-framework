<?php

declare(strict_types=1);

namespace Mantle\Tests\Console;

use Mantle\Application\Application;
use Mantle\Console\Attributes\Argument;
use Mantle\Console\Attributes\Console_Command;
use Mantle\Console\Attributes\Option;
use Mantle\Console\Command;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\NullOutput;

class CommandInputAttributesTest extends TestCase {
	public function test_required_argument(): void {
		$argument = ( new Input_Command() )->getDefinition()->getArgument( 'post_id' );

		$this->assertTrue( $argument->isRequired() );
		$this->assertFalse( $argument->isArray() );
		$this->assertSame( 'The post ID.', $argument->getDescription() );
	}

	public function test_optional_argument(): void {
		$argument = ( new Input_Command() )->getDefinition()->getArgument( 'status' );

		$this->assertFalse( $argument->isRequired() );
		$this->assertNull( $argument->getDefault() );
	}

	public function test_argument_with_a_default_is_optional(): void {
		$argument = ( new Input_Command() )->getDefinition()->getArgument( 'type' );

		$this->assertFalse( $argument->isRequired() );
		$this->assertSame( 'post', $argument->getDefault() );
	}

	public function test_array_argument(): void {
		$argument = ( new Input_Command() )->getDefinition()->getArgument( 'tags' );

		$this->assertTrue( $argument->isArray() );
		$this->assertFalse( $argument->isRequired() );
	}

	public function test_required_array_argument(): void {
		$argument = ( new Required_Array_Command() )->getDefinition()->getArgument( 'ids' );

		$this->assertTrue( $argument->isArray() );
		$this->assertTrue( $argument->isRequired() );
	}

	public function test_arguments_keep_declaration_order(): void {
		$this->assertSame(
			[ 'post_id', 'status', 'type', 'tags' ],
			array_keys( ( new Input_Command() )->getDefinition()->getArguments() ),
		);
	}

	public function test_flag_option(): void {
		$option = ( new Input_Command() )->getDefinition()->getOption( 'dry-run' );

		$this->assertFalse( $option->acceptValue() );
		$this->assertSame( 'd', $option->getShortcut() );
		$this->assertSame( 'Preview the changes.', $option->getDescription() );
	}

	public function test_value_option(): void {
		$option = ( new Input_Command() )->getDefinition()->getOption( 'limit' );

		$this->assertTrue( $option->acceptValue() );
		$this->assertNull( $option->getDefault() );
	}

	public function test_value_option_with_a_default(): void {
		$option = ( new Input_Command() )->getDefinition()->getOption( 'format' );

		$this->assertTrue( $option->acceptValue() );
		$this->assertSame( 'table', $option->getDefault() );
	}

	public function test_array_option(): void {
		$option = ( new Input_Command() )->getDefinition()->getOption( 'exclude' );

		$this->assertTrue( $option->isArray() );
		$this->assertSame( [ 'a', 'b' ], $option->getDefault() );
	}

	public function test_input_accessors_read_attribute_inputs(): void {
		$command = new Input_Command();
		$command->set_container( new Application() );

		$command->run(
			new ArrayInput(
				[
					'post_id'   => '10',
					'tags'      => [ 'one', 'two' ],
					'--dry-run' => true,
					'--limit'   => '5',
				]
			),
			new NullOutput(),
		);

		$this->assertSame( '10', $command->argument( 'post_id' ) );
		$this->assertNull( $command->argument( 'status' ) );
		$this->assertSame( 'post', $command->argument( 'type' ) );
		$this->assertSame( [ 'one', 'two' ], $command->argument( 'tags' ) );
		$this->assertTrue( $command->option( 'dry-run' ) );
		$this->assertSame( '5', $command->option( 'limit' ) );
		$this->assertSame( 'table', $command->option( 'format' ) );
		$this->assertSame( [ 'a', 'b' ], $command->option( 'exclude' ) );
	}

	public function test_missing_required_argument_fails(): void {
		$this->expectException( \RuntimeException::class );

		$command = new Input_Command();
		$command->set_container( new Application() );

		$command->run( new ArrayInput( [] ), new NullOutput() );
	}

	public function test_parent_inputs_come_first_and_children_can_override_them(): void {
		$definition = ( new Child_Input_Command() )->getDefinition();

		$this->assertSame( [ 'name', 'event' ], array_keys( $definition->getArguments() ) );
		$this->assertSame( 'Overridden.', $definition->getArgument( 'name' )->getDescription() );
		$this->assertSame( [ 'force' ], array_keys( $definition->getOptions() ) );
	}

	public function test_attribute_inputs_build_symfony_inputs(): void {
		$this->assertEquals(
			new InputArgument( 'ids', InputArgument::REQUIRED | InputArgument::IS_ARRAY, 'IDs.' ),
			( new Argument( 'ids', 'IDs.', array: true ) )->to_input(),
		);

		$this->assertEquals(
			new InputOption( 'format', 'f', InputOption::VALUE_OPTIONAL, '', 'table' ),
			( new Option( 'format', shortcut: 'f', default: 'table' ) )->to_input(),
		);
	}
}

#[Console_Command( 'input:command' )]
#[Argument( 'post_id', 'The post ID.' )]
#[Argument( 'status', optional: true )]
#[Argument( 'type', default: 'post' )]
#[Argument( 'tags', optional: true, array: true )]
#[Option( 'dry-run', 'Preview the changes.', shortcut: 'd' )]
#[Option( 'limit', value: true )]
#[Option( 'format', default: 'table' )]
#[Option( 'exclude', array: true, default: [ 'a', 'b' ] )]
class Input_Command extends Command {
	public function handle(): void {}
}

#[Console_Command( 'input:required-array' )]
#[Argument( 'ids', array: true )]
class Required_Array_Command extends Command {}

#[Argument( 'name', 'Original.' )]
#[Option( 'force' )]
abstract class Parent_Input_Command extends Command {}

#[Console_Command( 'input:child' )]
#[Argument( 'event' )]
#[Argument( 'name', 'Overridden.' )]
class Child_Input_Command extends Parent_Input_Command {}
