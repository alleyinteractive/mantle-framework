<?php
/**
 * Schedule class file.
 *
 * @package Mantle
 *
 * @phpcs:disable WordPress.NamingConventions.ValidVariableName.PropertyNotSnakeCase
 */

declare(strict_types=1);

namespace Mantle\Scheduling;

use Cron\CronExpression;
use DateTimeZone;
use InvalidArgumentException;
use Mantle\Console\Command;
use Mantle\Contracts\Application;
use Mantle\Contracts\Container;
use Mantle\Contracts\Exceptions\Handler;
use Mantle\Contracts\Queue\Job;
use Mantle\Scheduling\Attributes\Schedule as Schedule_Attribute;
use Mantle\Support\Collection;
use Mantle\Support\Reflector;
use Mantle\Support\Traits\Loads_Classes;
use ReflectionClass;
use RuntimeException;

use function Mantle\Support\Helpers\collect;

/**
 * Event Scheduler
 */
class Schedule {
	use Loads_Classes;

	/**
	 * WordPress cron hook for the scheduler.
	 *
	 * @var string
	 */
	public const CRON_HOOK = 'mantle_scheduled_event';

	/**
	 * Timezone for scheduling.
	 */
	protected ?DateTimeZone $timezone = null;

	/**
	 * All of the events on the schedule.
	 *
	 * @var Event[]
	 */
	protected $events = [];

	/**
	 * Directories to discover #[Schedule] classes in, keyed by path to namespace.
	 *
	 * @var array<string, string>
	 */
	protected array $discovery_paths = [];

	/**
	 * Indicates if the application's console and jobs directories should be discovered.
	 */
	protected bool $discover_application = false;

	/**
	 * Discovery paths that have already been scanned.
	 *
	 * @var array<string, true>
	 */
	protected array $discovered_paths = [];

	/**
	 * Constructor.
	 *
	 * @param Application  $container Application container instance.
	 * @param DateTimeZone $timezone Timezone instance, optional.
	 */
	public function __construct( protected Application $container, ?DateTimeZone $timezone = null ) {
		$this->timezone = $timezone instanceof \DateTimeZone ? $timezone : \wp_timezone();
	}

	/**
	 * Get the timezone instance for scheduling.
	 */
	protected function get_timezone(): DateTimeZone {
		return $this->timezone ?? \wp_timezone();
	}

	/**
	 * Schedule the WordPress cron event for the scheduler.
	 */
	public function schedule_cron_event(): void {
		if ( ! is_blog_installed() ) {
			return;
		}

		if ( ! wp_next_scheduled( static::CRON_HOOK ) ) {
			$result = wp_schedule_event( time(), 'mantle_schedule_every_minute', static::CRON_HOOK, [], true );

			if ( is_wp_error( $result ) ) {
				$this->container[ Handler::class ]->report(
					new \RuntimeException( $result->get_error_message() ),
				);
			}
		}

		\add_action( static::CRON_HOOK, function (): void {
			// Set a limit of 60 seconds because the event runs every minute.
			set_time_limit( 60 );

			$this->run_due_events();
		} );
	}

	/**
	 * Run the scheduled events that are due to run.
	 */
	public function run_due_events(): void {
		$this
			->due_events( $this->container )
			->each( fn ( Event $event ) => $event->run( $this->container ) );
	}

	/**
	 * Add a new command event.
	 *
	 * @param class-string<\Mantle\Console\Command> $command Command class to run.
	 * @param array<string>                         $arguments Arguments for the command.
	 * @param array<string>                         $assoc_args Assoc. arguments for the command.
	 *
	 * @throws RuntimeException Thrown on missing command.
	 * @throws RuntimeException Thrown invalid command class.
	 */
	public function command( string $command, array $arguments = [], array $assoc_args = [] ): Event {
		if ( ! class_exists( $command ) ) {
			throw new RuntimeException( "Command class not found: [{$command}]" );
		}

		if ( ! is_subclass_of( $command, Command::class ) ) {
			throw new RuntimeException( "Invalid command class passed: [{$command}]" );
		}

		$event = new Command_Event( $command, $arguments, $assoc_args, $this->get_timezone() );

		$this->events[] = $event;

		return $event;
	}

	/**
	 * Add a new job event.
	 *
	 * @param class-string  $job Job class to run.
	 * @param array<string> $arguments Arguments for the command.
	 *
	 * @throws RuntimeException Thrown on missing command.
	 * @throws RuntimeException Thrown invalid command class..
	 */
	public function job( string $job, array $arguments = [] ): Event {
		if ( ! class_exists( $job ) ) {
			throw new RuntimeException( "Job class not found: [{$job}]" );
		}

		if ( ! is_subclass_of( $job, Job::class ) ) {
			throw new RuntimeException( "Invalid command class passed: [{$job}]" );
		}

		$event = new Job_Event( $job, $arguments, $this->get_timezone() );

		$this->events[] = $event;

		return $event;
	}

	/**
	 * Add a callback event.
	 *
	 * @param callable      $callback Callback to run.
	 * @param array<string> $arguments Arguments for the callback.
	 */
	public function call( callable $callback, array $arguments = [] ): Event {
		$event = new Event( $callback, $arguments, $this->get_timezone() );

		$this->events[] = $event;

		return $event;
	}

	/**
	 * Add an event for each #[Schedule] attribute on a command or job class.
	 *
	 * @param class-string $class Command or job class.
	 * @return list<Event>
	 *
	 * @throws InvalidArgumentException Thrown on an unknown frequency.
	 */
	public function from_attributes( string $class ): array {
		$events = [];

		foreach ( Reflector::class_attributes( $class, Schedule_Attribute::class ) as $attribute ) {
			[ $type, $frequency ] = $this->parse_frequency( $attribute, $class );

			$event = is_subclass_of( $class, Command::class )
				? $this->command( $class )
				: $this->job( $class );

			$events[] = 'cron' === $type
				? $event->cron( $frequency )
				: $event->{$frequency}( ...$attribute->with );
		}

		return $events;
	}

	/**
	 * Discover #[Schedule] classes in a directory when the events are first read.
	 *
	 * @param string $path      Directory to scan.
	 * @param string $namespace Namespace of the classes in the directory.
	 */
	public function discover( string $path, string $namespace ): static {
		$this->discovery_paths[ $path ] = $namespace;

		return $this;
	}

	/**
	 * Discover #[Schedule] classes in the application's console and jobs directories.
	 *
	 * The paths and namespace are read when the events are, not when this is called.
	 */
	public function discover_application(): static {
		$this->discover_application = true;

		return $this;
	}

	/**
	 * Get the directories to discover #[Schedule] classes in.
	 *
	 * @return array<string, string> Namespaces keyed by path.
	 */
	public function discovery_paths(): array {
		if ( $this->discover_application ) {
			$this->discover_application = false;

			$namespace = $this->container->get_namespace();

			$this->discovery_paths = [
				$this->container->get_app_path( 'console' ) => $namespace . '\\Console',
				$this->container->get_app_path( 'jobs' ) => $namespace . '\\Jobs',
			] + $this->discovery_paths;
		}

		return $this->discovery_paths;
	}

	/**
	 * Add the events for the classes in the discovery paths.
	 */
	protected function discover_events(): void {
		foreach ( array_diff_key( $this->discovery_paths(), $this->discovered_paths ) as $path => $namespace ) {
			$this->discovered_paths[ $path ] = true;

			if ( ! is_dir( $path ) ) {
				continue;
			}

			foreach ( static::classes_from_path( $path, $namespace ) as $class ) {
				if ( ( new ReflectionClass( $class ) )->isInstantiable() ) {
					$this->from_attributes( $class );
				}
			}
		}
	}

	/**
	 * Get the frequency method or cron expression of a #[Schedule] attribute.
	 *
	 * @param Schedule_Attribute $attribute Schedule attribute.
	 * @param class-string       $class     Class the attribute is on.
	 * @return array{0: 'method'|'cron', 1: string}
	 *
	 * @throws InvalidArgumentException Thrown on an unknown frequency.
	 */
	protected function parse_frequency( Schedule_Attribute $attribute, string $class ): array {
		$frequency = $attribute->frequency instanceof Every ? $attribute->frequency->value : $attribute->frequency;

		if ( in_array( $frequency, get_class_methods( Manages_Frequencies::class ), true ) ) {
			return [ 'method', $frequency ];
		}

		if ( CronExpression::isValidExpression( $frequency ) ) {
			return [ 'cron', $frequency ];
		}

		throw new InvalidArgumentException( "Unknown schedule frequency [{$frequency}] on [{$class}]." );
	}

	/**
	 * Get all of the events on the schedule that are due.
	 *
	 * @param Application $app Application instance.
	 * @return Collection<int, Event>
	 */
	public function due_events( Application $app ): Collection {
		return collect( $this->events() )->filter(
			static fn ( Event $event ) => $event->is_due( $app ),
		);
	}

	/**
	 * Get all of the events on the schedule.
	 *
	 * @return Event[]
	 */
	public function events(): array {
		$this->discover_events();

		return $this->events;
	}
}
