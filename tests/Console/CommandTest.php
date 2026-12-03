<?php

namespace Mantle\Tests\Console;

use Mantle\Application\Application;
use Mantle\Console\Attributes\Argument;
use Mantle\Console\Attributes\Console_Command;
use Mantle\Console\Attributes\Hide_Console_Isolation_Mode;
use Mantle\Console\Attributes\Option;
use Mantle\Console\Command;
use Mantle\Container\Container;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

class CommandTest extends TestCase {

	public function test_kernel_register_accepts_command_instance(): void {
		\Mantle\Console\Application::forget_bootstrappers();

		$app    = new Application();
		$kernel = new \Mantle\Framework\Console\Kernel( $app );

		$kernel->register(
			new #[Console_Command( 'foo:instance' )] class extends Command {}
		);

		$console = new \Mantle\Console\Application( $app );

		$this->assertTrue( $console->has( 'foo:instance' ) );

		\Mantle\Console\Application::forget_bootstrappers();
	}

	public function test_registering_command_with_just_name(): void {
		$command = new #[Console_Command( 'foo:bar' )] class extends Command {};

		$this->assertSame( 'foo:bar', $command->getName() );
	}

	public function test_command_argument_and_option_registration(): void {
		$command = new
			#[Console_Command( 'foo:bar' )]
			#[Argument( 'arg1' )]
			#[Argument( 'arg2', optional: true )]
			#[Option( 'opt1' )]
			#[Option( 'opt2', value: true )]
			#[Option( 'opt3', array: true )]
			class extends Command {};

		$this->assertSame( 'foo:bar', $command->getName() );
		$this->assertSame( [ 'arg1', 'arg2' ], array_keys( $command->getDefinition()->getArguments() ) );
		$this->assertSame( [ 'opt1', 'opt2', 'opt3' ], array_keys( $command->getDefinition()->getOptions() ) );
		$this->assertSame( 1, $command->getDefinition()->getArgumentRequiredCount() );
	}

	public function test_command_argument_and_option_reading(): void {
		$command = new
			#[Console_Command( 'foo:bar' )]
			#[Argument( 'arg1' )]
			#[Argument( 'arg2', optional: true )]
			#[Option( 'opt1' )]
			#[Option( 'opt2', value: true )]
			#[Option( 'opt3', array: true )]
			class extends Command {
			public function __invoke(): void { }
		};

		$command->set_container( new Application() );

		$command->run( new ArrayInput( [
			'arg1' => 'value1',
			'arg2' => 'value2',
			'--opt1' => true,
			'--opt2' => 'value3',
			'--opt3' => [ 'value4', 'value5' ],
		] ), new NullOutput() );

		$this->assertTrue( $command->has_argument( 'arg1' ) );
		$this->assertSame(
			[
				'arg1' => 'value1',
				'arg2' => 'value2',
			],
			$command->arguments(),
		);

		$this->assertSame( 'value1', $command->argument( 'arg1' ) );
		$this->assertSame( 'value2', $command->argument( 'arg2' ) );
		$this->assertTrue( $command->option( 'opt1' ) );
		$this->assertSame( 'value3', $command->option( 'opt2' ) );
		$this->assertSame( [ 'value4', 'value5' ], $command->option( 'opt3' ) );
	}

	public function test_command_invalid_arguments(): void {
		$this->expectException( \InvalidArgumentException::class );

		$command = new #[Console_Command( 'foo:bar' )] #[Argument( 'arg1' )] class extends Command {};

		$command->set_container( new Application() );

		$command->run( new ArrayInput( [
			'arg1' => 'value1',
			'arg2' => 'value2',
		] ), new NullOutput() );
	}

	public function test_command_hidden(): void {
		$command = new #[Console_Command( 'foo:bar' )] class extends Command {
			public function parentIsHidden(): bool {
				return parent::isHidden();
			}
		};

		$this->assertFalse( $command->isHidden() );
		$this->assertFalse( $command->parentIsHidden() );

		$command->setHidden( true );

		$this->assertTrue( $command->isHidden() );
		$this->assertTrue( $command->parentIsHidden() );
	}

	public function test_signature_string(): void {
		$command = new #[Console_Command( name: 'foo:bar', signature: '{arg1} {--opt1}' )] class extends Command {};

		$this->assertSame( 'foo:bar', $command->getName() );
		$this->assertSame( [ 'arg1' ], array_keys( $command->getDefinition()->getArguments() ) );
		$this->assertSame( [ 'opt1' ], array_keys( $command->getDefinition()->getOptions() ) );
	}

	public function test_description_and_help_from_attribute(): void {
		$command = new #[Console_Command( name: 'foo:bar', description: 'A description.', help: 'Some help.' )] class extends Command {};

		$this->assertSame( 'A description.', $command->getDescription() );
		$this->assertSame( 'Some help.', $command->getHelp() );
	}

	public function test_attribute_fields_are_inherited_from_parent_classes(): void {
		$command = new Child_Command();

		$this->assertSame( 'child:command', $command->getName() );
		$this->assertSame( 'Parent description.', $command->getDescription() );
		$this->assertSame( [ 'name' ], array_keys( $command->getDefinition()->getArguments() ) );
	}

	public function test_child_attribute_fields_override_parent_fields(): void {
		$command = new Overriding_Child_Command();

		$this->assertSame( 'child:override', $command->getName() );
		$this->assertSame( 'Child description.', $command->getDescription() );
	}

	public function test_symfony_as_command_attribute(): void {
		$command = new #[AsCommand( name: 'symfony:command', description: 'From Symfony.', help: 'Symfony help.' )] class extends Command {};

		$this->assertSame( 'symfony:command', $command->getName() );
		$this->assertSame( 'symfony:command', $command->get_name() );
		$this->assertSame( 'From Symfony.', $command->getDescription() );
		$this->assertSame( 'Symfony help.', $command->getHelp() );
	}

	public function test_hide_console_isolation_mode_is_inherited(): void {
		$this->assertTrue( ( new Hidden_Child_Command() )->isHidden() );
	}
}

#[Console_Command( description: 'Parent description.' )]
#[Argument( 'name' )]
abstract class Parent_Command extends Command {}

#[Console_Command( name: 'child:command' )]
class Child_Command extends Parent_Command {}

#[Console_Command( name: 'child:override', description: 'Child description.' )]
class Overriding_Child_Command extends Parent_Command {}

#[Hide_Console_Isolation_Mode]
#[Console_Command( 'hidden:parent' )]
abstract class Hidden_Parent_Command extends Command {}

class Hidden_Child_Command extends Hidden_Parent_Command {}
