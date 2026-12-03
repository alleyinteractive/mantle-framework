<?php
/**
 * Command class file.
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Console;

use Mantle\Contracts\Application as Application_Contract;
use InvalidArgumentException;
use Mantle\Console\Attributes\Argument;
use Mantle\Console\Attributes\Console_Command;
use Mantle\Console\Attributes\Hide_Console_Isolation_Mode;
use Mantle\Console\Attributes\Option;
use Mantle\Framework\Bootloader;
use Mantle\Support\Reflector;
use Mantle\Support\Traits\Macroable;
use Symfony\Component\Console\Command\Command as Symfony_Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

use function Mantle\Support\Helpers\mixed;

/**
 * CLI Command for Service Providers
 */
abstract class Command extends Symfony_Command {
	use Concerns\Interacts_With_IO;
	use Macroable;

	/**
	 * Container instance.
	 */
	protected Application_Contract $container;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$name        = null;
		$signature   = null;
		$description = null;
		$help        = null;

		foreach ( Reflector::class_attributes( $this, Console_Command::class ) as $attribute ) {
			$name        ??= $attribute->name;
			$signature   ??= $attribute->signature;
			$description ??= $attribute->description;
			$help        ??= $attribute->help;
		}

		if ( ! empty( $signature ) ) {
			if ( ! empty( $name ) && ! str_starts_with( $signature, $name ) ) {
				$signature = $name . ' ' . $signature;
			}

			$this->set_definition_from_signature( $signature );
		} else {
			parent::__construct( $name );
		}

		foreach ( $this->input_attributes( Argument::class ) as $argument ) {
			$this->getDefinition()->addArgument( $argument->to_input() );
		}

		foreach ( $this->input_attributes( Option::class ) as $option ) {
			$this->getDefinition()->addOption( $option->to_input() );
		}

		if ( null !== $description ) {
			$this->setDescription( $description );
		}

		if ( null !== $help ) {
			$this->setHelp( $help );
		}

		if ( Reflector::class_attribute( $this, Hide_Console_Isolation_Mode::class ) ) {
			$this->setHidden( true );
		}
	}

	/**
	 * Get the #[Argument] or #[Option] attributes for the command, parent classes first.
	 *
	 * A child class that redeclares an input by name replaces the parent's in place.
	 *
	 * @template T of Argument|Option
	 *
	 * @param class-string<T> $attribute The attribute class.
	 * @return list<T>
	 */
	protected function input_attributes( string $attribute ): array {
		$inputs    = [];
		$inherited = 0;

		// Reflector returns a class's own attributes followed by its parents', so slice off the inherited tail.
		foreach ( array_reverse( [ static::class, ...array_values( class_parents( $this ) ) ] ) as $class ) {
			$attributes = Reflector::class_attributes( $class, $attribute );

			foreach ( array_slice( $attributes, 0, count( $attributes ) - $inherited ) as $input ) {
				$inputs[ $input->name ] = $input;
			}

			$inherited = count( $attributes );
		}

		return array_values( $inputs );
	}

	/**
	 * Set up the command's name, arguments, and options from a signature.
	 *
	 * @param string $signature The command signature, such as `foo:bar {arg} {--opt}`.
	 */
	protected function set_definition_from_signature( string $signature ): void {
		[ $name, $arguments, $options ] = Parser::parse( $signature );

		parent::__construct( is_string( $name ) ? $name : null );

		$this->getDefinition()->addArguments( $arguments );
		$this->getDefinition()->addOptions( $options );
	}

	/**
	 * Getter for the command name.
	 */
	public function get_name(): string {
		return (string) $this->getName();
	}

	/**
	 * Runs the command.
	 *
	 * {@inheritDoc}
	 *
	 * @see \Symfony\Component\Console\Command\Command::run()
	 *
	 * @param InputInterface  $input
	 * @param OutputInterface $output
	 */
	#[\Override]
	public function run( InputInterface $input, OutputInterface $output ): int {
		$this->output = $this->container->make(
			Output_Style::class,
			[
				'input'  => $input,
				'output' => $output,
			]
		);

		return parent::run( $this->input = $input, $this->output );
	}

	/**
	 * Execute the console command.
	 *
	 * @throws InvalidArgumentException Thrown on invalid command.
	 *
	 * @param InputInterface  $input
	 * @param OutputInterface $output
	 */
	protected function execute( InputInterface $input, OutputInterface $output ): int {
		$this->set_input( $input );
		$this->set_output( $output );

		$method = method_exists( $this, 'handle' ) ? 'handle' : '__invoke';

		if ( ! method_exists( $this, $method ) ) {
			throw new InvalidArgumentException( 'The command is missing a handle or __invoke method.' );
		}

		$callable = [ $this, $method ];

		if ( ! is_callable( $callable ) ) {
			throw new InvalidArgumentException( "The command's {$method} method is not callable." );
		}

		return mixed( $this->container->call( $callable ) )->int();
	}

	/**
	 * Run another command.
	 *
	 * @param string          $command Command to run.
	 * @param array<string>   $options Options for the command.
	 * @param OutputInterface $output Output interface.
	 * @return int|mixed
	 *
	 * @throws InvalidArgumentException Thrown on invalid command.
	 */
	public function call( string $command, array $options = [], ?OutputInterface $output = null ) {
		$prefix = Bootloader::instance()->get_wp_cli_command_prefix();

		if ( str_starts_with( $command, $prefix . ' ' ) ) {
			$command = substr( $command, strlen( $prefix ) + 1 );

			$application = $this->getApplication();

			if ( ! $application instanceof \Symfony\Component\Console\Application ) {
				throw new InvalidArgumentException( 'Unable to proxy to WP-CLI when application instance is missing.' );
			}

			// Attempt to resolve the command from the container and run it.
			$command = $application->find( $command );

			return $command->run( new ArrayInput( $options ), $output ?: new ConsoleOutput() );
		}

		if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
			throw new InvalidArgumentException( 'Unable to proxy to WP-CLI when not running in WP-CLI mode.' );
		}

		return \WP_CLI::runcommand( $command, $options );
	}

	/**
	 * Set the application container.
	 *
	 * @param Application_Contract $container Application container.
	 */
	public function set_container( Application_Contract $container ): void {
		$this->container = $container;
	}

	/**
	 * Retrieve the application container.
	 */
	public function get_container(): Application_Contract {
		return $this->container;
	}

	/**
	 * Fail the command.
	 *
	 * @param Throwable|string|null $exception Exception to throw.
	 *
	 * @throws Manually_Failed_Exception|Throwable Thrown exception.
	 */
	public function fail( Throwable|string|null $exception = null ): void {
		$exception ??= 'Command manually failed.';

		if ( is_string( $exception ) ) {
			$exception = new Manually_Failed_Exception( $exception );
		}

		throw $exception;
	}
}
