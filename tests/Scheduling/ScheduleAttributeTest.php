<?php
namespace Mantle\Tests\Scheduling;

use InvalidArgumentException;
use Mantle\Console\Command;
use Mantle\Contracts\Queue\Job;
use Mantle\Scheduling\Attributes\Schedule as Schedule_Attribute;
use Mantle\Scheduling\Command_Event;
use Mantle\Scheduling\Event;
use Mantle\Scheduling\Every;
use Mantle\Scheduling\Job_Event;
use Mantle\Scheduling\Schedule;
use Mantle\Testing\FrameworkTestCase;
use Mantle\Tests\Scheduling\Fixtures\Discover\Daily_Command;
use Mantle\Tests\Scheduling\Fixtures\Discover\Every_Minute_Job;
use PHPUnit\Framework\Attributes\DataProvider;

class ScheduleAttributeTest extends FrameworkTestCase {
	protected function tearDown(): void {
		unset( $_SERVER['__scheduled_job_ran'] );

		parent::tearDown();
	}

	public function test_command_scheduled_by_method_name(): void {
		$events = $this->schedule()->from_attributes( Daily_Command::class );

		$this->assertCount( 1, $events );
		$this->assertInstanceOf( Command_Event::class, $events[0] );
		$this->assertSame( '0 0 * * *', $events[0]->get_expression() );
	}

	public function test_job_scheduled_by_every_enum(): void {
		$events = $this->schedule()->from_attributes( Every_Minute_Job::class );

		$this->assertCount( 1, $events );
		$this->assertInstanceOf( Job_Event::class, $events[0] );
		$this->assertSame( '* * * * *', $events[0]->get_expression() );
	}

	/**
	 * @param class-string $class
	 */
	#[DataProvider( 'frequencies' )]
	public function test_frequency( string $class, string $expression ): void {
		$events = $this->schedule()->from_attributes( $class );

		$this->assertCount( 1, $events );
		$this->assertSame( $expression, $events[0]->get_expression() );
	}

	/**
	 * @return array<string, array{class-string, string}>
	 */
	public static function frequencies(): array {
		return [
			'enum'                  => [ Hourly_Command::class, '0 * * * *' ],
			'method with arguments' => [ Daily_At_Command::class, '30 13 * * *' ],
			'cron expression'       => [ Cron_Command::class, '*/5 * * * 1-5' ],
		];
	}

	public function test_repeated_attributes_add_an_event_each(): void {
		$events = $this->schedule()->from_attributes( Twice_Scheduled_Command::class );

		$this->assertCount( 2, $events );
		$this->assertSame( '0 0 * * *', $events[0]->get_expression() );
		$this->assertSame( '0 0 * * 0', $events[1]->get_expression() );
	}

	public function test_events_are_added_to_the_schedule(): void {
		$schedule = $this->schedule();
		$events   = $schedule->from_attributes( Daily_Command::class );

		$this->assertSame( $events, $schedule->events() );
	}

	public function test_class_without_attribute_adds_nothing(): void {
		$schedule = $this->schedule();

		$this->assertSame( [], $schedule->from_attributes( Unattributed_Job::class ) );
		$this->assertSame( [], $schedule->events() );
	}

	public function test_unknown_frequency_throws(): void {
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessage( 'not-a-frequency' );

		$this->schedule()->from_attributes( Invalid_Frequency_Command::class );
	}

	public function test_non_frequency_method_throws(): void {
		$this->expectException( InvalidArgumentException::class );

		$this->schedule()->from_attributes( Non_Frequency_Method_Command::class );
	}

	public function test_discovers_scheduled_classes_in_a_directory(): void {
		$schedule = $this->schedule()->discover( __DIR__ . '/Fixtures/Discover', 'Mantle\Tests\Scheduling\Fixtures\Discover' );

		$events = collect( $schedule->events() )
			->map( static fn ( Event $event ) => [ $event::class, $event->get_expression() ] )
			->sort()
			->values()
			->all();

		$this->assertSame(
			[
				[ Command_Event::class, '0 0 * * *' ],
				[ Job_Event::class, '* * * * *' ],
			],
			$events,
		);
	}

	public function test_discovery_is_lazy_and_runs_once(): void {
		$schedule = $this->schedule()->discover( __DIR__ . '/Fixtures/Discover', 'Mantle\Tests\Scheduling\Fixtures\Discover' );

		$this->assertCount( 2, $schedule->events() );
		$this->assertCount( 2, $schedule->events() );
	}

	public function test_discovering_another_directory_later_keeps_earlier_events_once(): void {
		$schedule = $this->schedule()->discover( __DIR__ . '/Fixtures/Discover', 'Mantle\Tests\Scheduling\Fixtures\Discover' );

		$this->assertCount( 2, $schedule->events() );

		$schedule->discover( __DIR__ . '/Fixtures/Missing', 'Mantle\Tests\Scheduling\Fixtures\Missing' );

		$this->assertCount( 2, $schedule->events() );
	}

	public function test_discovery_skips_missing_directories(): void {
		$schedule = $this->schedule()->discover( __DIR__ . '/Fixtures/Missing', 'Mantle\Tests\Scheduling\Fixtures\Missing' );

		$this->assertSame( [], $schedule->events() );
	}

	public function test_discovered_job_runs_when_due(): void {
		$this->schedule()
			->discover( __DIR__ . '/Fixtures/Discover', 'Mantle\Tests\Scheduling\Fixtures\Discover' )
			->run_due_events();

		$this->assertTrue( $_SERVER['__scheduled_job_ran'] ?? false );
	}

	public function test_scheduler_discovers_the_application_console_and_jobs_directories(): void {
		$app   = app();
		$paths = $app->make( 'scheduler' )->discovery_paths();

		$this->assertSame( $app->get_app_path( 'console' ), array_key_first( $paths ) );
		$this->assertSame( $app->get_namespace() . '\Console', $paths[ $app->get_app_path( 'console' ) ] );
		$this->assertSame( $app->get_namespace() . '\Jobs', $paths[ $app->get_app_path( 'jobs' ) ] );
	}

	public function test_application_discovery_paths_are_read_lazily(): void {
		$app      = app();
		$schedule = $this->schedule()->discover_application();
		$app_path = $app->get_app_path();

		$app->set_app_path( __DIR__ . '/Fixtures' );

		try {
			$this->assertArrayHasKey( __DIR__ . '/Fixtures/console', $schedule->discovery_paths() );
		} finally {
			$app->set_app_path( $app_path );
		}
	}

	protected function schedule(): Schedule {
		return new Schedule( app() );
	}
}

#[Schedule_Attribute( Every::HOUR )]
class Hourly_Command extends Command {}

#[Schedule_Attribute( 'dailyAt', with: [ '13:30' ] )]
class Daily_At_Command extends Command {}

#[Schedule_Attribute( '*/5 * * * 1-5' )]
class Cron_Command extends Command {}

#[Schedule_Attribute( Every::DAY )]
#[Schedule_Attribute( Every::WEEK )]
class Twice_Scheduled_Command extends Command {}

#[Schedule_Attribute( 'not-a-frequency' )]
class Invalid_Frequency_Command extends Command {}

#[Schedule_Attribute( 'run' )]
class Non_Frequency_Method_Command extends Command {}

class Unattributed_Job implements Job {
	public function handle(): void {}
}
