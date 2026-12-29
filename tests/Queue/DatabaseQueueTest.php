<?php
namespace Mantle\Tests\Queue;

use Carbon\Carbon;
use Mantle\Contracts\Exceptions\Handler as ExceptionHandler;
use Mantle\Contracts\Queue\Can_Queue;
use Mantle\Contracts\Queue\Job;
use Mantle\Queue\Admin\Queue_Job_Admin_Page;
use Mantle\Queue\Attributes\RetryBackoff;
use Mantle\Queue\Attributes\Timeout;
use Mantle\Queue\Attributes\Tries;
use Mantle\Queue\Database_Queue_Provider;
use Mantle\Queue\Database_Scheduler;
use Mantle\Queue\Dispatchable;
use Mantle\Queue\Events\Job_Failed;
use Mantle\Queue\Jobs\Database_Job;
use Mantle\Queue\Jobs\Database_Job_Record;
use Mantle\Queue\Jobs\Status;
use Mantle\Queue\Queueable;
use Mantle\Testing\Concerns\Refresh_Database;
use Mantle\Testing\FrameworkTestCase;
use Mockery;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Throwable;

use function Mantle\Queue\dispatch;

/**
 * WordPress Queue Provider Test
 */
#[Group( 'queue' )]
#[Group( 'wordpress-queue' )]
class DatabaseQueueTest extends FrameworkTestCase {
	use Refresh_Database;

	public function test_cron_action(): void {
		$this->assertTrue( has_action( Database_Scheduler::EVENT ) );
	}

	public function test_job_dispatch(): void {
		$_SERVER['__example_job'] = false;

		$this->assertDatabaseDoesNotHave( 'mantle_queue', [ 'queue' => 'default', 'status' => Status::PENDING->value ] );
		$this->assertJobNotQueued( Example_Job::class );
		$this->assertJobNotQueued( Example_Job::class, queue: 'default' );
		$this->assertNotInCronQueue( Example_Job::class );

		Example_Job::dispatch();

		$this->assertDatabaseHas( 'mantle_queue', [ 'queue' => 'default', 'status' => Status::PENDING->value ], 1 );
		$this->assertInCronQueue( Example_Job::class );
		$this->assertFalse( $_SERVER['__example_job'] );

		// Force the cron to be dispatched which will execute the queued job.
		$this->dispatch_queue();

		$this->assertTrue( $_SERVER['__example_job'] );

		// Ensure that the queued job post was deleted.
		$this->assertDatabaseDoesNotHave( 'mantle_queue', [ 'queue' => 'default', 'status' => Status::PENDING->value ] );
		$this->assertDatabaseHas( 'mantle_queue', [ 'queue' => 'default', 'status' => Status::COMPLETED->value ] );
	}

	public function test_admin_escapes_job_arguments_and_log(): void {
		require_once ABSPATH . 'wp-admin/includes/admin.php';

		$this->acting_as( 'administrator' );
		set_current_screen( 'tools_page_mantle-queue' );

		Job_With_Markup::dispatch( '<img src=x onerror=alert(1)>' );

		$this->dispatch_queue();

		$record = Database_Job_Record::query()->where( 'status', Status::FAILED->value )->first();

		$this->assertInstanceOf( Database_Job_Record::class, $record );

		ob_start();
		( new Queue_Job_Admin_Page() )->render();
		$table = (string) ob_get_clean();

		$_GET['job'] = $record->id;

		ob_start();
		( new Queue_Job_Admin_Page() )->render();
		$single = (string) ob_get_clean();

		unset( $_GET['job'] );
		set_current_screen( 'front' );

		$this->assertStringNotContainsString( '<img', $table );
		$this->assertSame( 1, substr_count( $table, '&lt;img src=x' ) );

		// Once in the arguments and once in the exception message in the log.
		$this->assertStringNotContainsString( '<img', $single );
		$this->assertSame( 2, substr_count( $single, '&lt;img src=x' ) );
	}

	public function test_reclaims_expired_running_job(): void {
		$_SERVER['__example_job'] = false;

		Example_Job::dispatch();

		// Simulate a worker that claimed the job and then crashed: mark it running
		// with a lock timestamp in the past.
		$record = Database_Job_Record::query()
			->where( 'status', Status::PENDING->value )
			->first();

		$this->assertNotNull( $record );

		$record->save( [
			'status'           => Status::RUNNING->value,
			'available_at_gmt' => now()->subMinutes( 15 )->toDateTimeString(),
		] );

		// The expired lock should allow the job to be reclaimed and run.
		$this->dispatch_queue();

		$this->assertTrue( $_SERVER['__example_job'] );
		$this->assertDatabaseHas( 'mantle_queue', [ 'queue' => 'default', 'status' => Status::COMPLETED->value ] );
	}

	public function test_does_not_reclaim_locked_running_job(): void {
		$_SERVER['__example_job'] = false;

		Example_Job::dispatch();

		// A running job whose lock is still in the future must not be picked up.
		$record = Database_Job_Record::query()
			->where( 'status', Status::PENDING->value )
			->first();

		$this->assertNotNull( $record );

		$record->save( [
			'status'           => Status::RUNNING->value,
			'available_at_gmt' => now()->addMinutes( 15 )->toDateTimeString(),
		] );

		$this->dispatch_queue();

		$this->assertFalse( $_SERVER['__example_job'] );
		$this->assertDatabaseHas( 'mantle_queue', [ 'queue' => 'default', 'status' => Status::RUNNING->value ] );
	}

	public function test_job_dispatch_now(): void {
		$this->assertNotInCronQueue( Example_Job::class );

		$_SERVER['__example_job'] = false;

		Example_Job::dispatch_now( false );

		$this->assertTrue( $_SERVER['__example_job'] );
		$this->assertJobNotQueued( Example_Job::class, [ false ] );
		$this->assertDatabaseDoesNotHave( 'mantle_queue', [ 'queue' => 'default', 'status' => Status::PENDING->value ] );
	}

	public function test_job_failure(): void {
		$_SERVER['__failed_run'] = 0;

		app()['events']->listen( Job_Failed::class, static fn () => $_SERVER['__failed_run']++ );

		$this->assertDatabaseDoesNotHave(
			'mantle_queue',
			[
				'queue' => 'default',
				'status' => Status::PENDING->value,
			],
		);

		Job_To_Fail::dispatch();

		$this->assertDatabaseHas( 'mantle_queue', [
			'queue'  => 'default',
			'status' => Status::PENDING->value,
		], 1 );

		$this->dispatch_queue();

		$this->assertDatabaseDoesNotHave( 'mantle_queue', [ 'queue' => 'default', 'status' => Status::PENDING->value ] );
		$this->assertSame( 2, $_SERVER['__failed_run'] );

		// Get the last database job record and ensure it has the correct date set.
		$record = Database_Job_Record::query()
			->where( 'status', Status::FAILED->value )
			->orderBy( 'id', 'desc' )
			->first();

		$this->assertNotNull( $record );
		$this->assertNotNull( $record->last_attempt_gmt );
	}

	public function test_job_fail_and_retry(): void {
		$_SERVER['__failed_run'] = 0;

		Job_To_Fail_Retry::dispatch();

		$this->assertDatabaseHas( 'mantle_queue', [
			'queue'  => 'default',
			'status' => Status::PENDING->value,
		], 1 );

		$this->dispatch_queue();

		$this->assertDatabaseHas( 'mantle_queue', [
			'queue'  => 'default',
			'status' => Status::PENDING->value,
			'attempts' => 1,
		], 1 );

		$this->assertSame( 1, $_SERVER['__failed_run'] );

		// Check if the available_at_gmt is set to the retry backoff time.
		$record = Database_Job_Record::query()
			->where( 'status', Status::PENDING->value )
			->orderBy( 'id', 'desc' )
			->first();

		$this->assertNotNull( $record );
		$this->assertTrue( now()->isBefore( Carbon::parse( $record->available_at_gmt ) ) );

		// Run it through again to ensure it retries.
		$record->save( [
			'available_at_gmt' => now()->toDateTimeString(),
		] );

		$this->dispatch_queue();

		// Refresh the record to ensure we have the latest data.
		$record = $record->refresh();

		$this->assertNotNull( $record );

		$this->assertSame( 2, $record->attempts );

		$this->assertDatabaseHas( 'mantle_queue', [
			'queue'  => 'default',
			'status' => Status::PENDING->value,
			'attempts' => 2,
		], 1 );

		$this->assertSame( 2, $_SERVER['__failed_run'] );

		// Run it once more to ensure it fails finally (max of 3 attempts).
		$record->save( [
			'available_at_gmt' => now()->toDateTimeString(),
		] );

		$this->dispatch_queue();

		// Refresh the record to ensure we have the latest data.
		$record = $record->refresh();

		$this->assertNotNull( $record );

		$this->assertSame( 3, $record->attempts );

		$this->assertDatabaseHas( 'mantle_queue', [
			'queue'  => 'default',
			'status' => Status::FAILED->value,
			'attempts' => 3,
		], 1 );

		$this->assertSame( 3, $_SERVER['__failed_run'] );
	}

	public function test_queue_attributes_configure_the_job(): void {
		Job_To_Fail_Retry::dispatch();

		$job = new Database_Job( Database_Job_Record::query()->first_or_fail() );

		$this->assertSame( 3, $job->get_max_attempts() );
		$this->assertSame( 30, $job->get_retry_backoff() );
		$this->assertSame( 120, $job->get_timeout() );
	}

	public function test_queue_attributes_are_inherited_from_parent_classes(): void {
		Job_Inheriting_Queue_Attributes::dispatch();
		Job_Overriding_Queue_Attributes::dispatch();

		[ $inherited, $overridden ] = Database_Job_Record::query()
			->orderBy( 'id', 'asc' )
			->get()
			->map( fn ( Database_Job_Record $record ) => new Database_Job( $record ) )
			->all();

		$this->assertSame( 3, $inherited->get_max_attempts() );
		$this->assertSame( 30, $inherited->get_retry_backoff() );
		$this->assertSame( 120, $inherited->get_timeout() );

		$this->assertSame( 5, $overridden->get_max_attempts() );
		$this->assertSame( 30, $overridden->get_retry_backoff() );
	}

	public function test_queue_properties_are_ignored(): void {
		foreach ( [ 'tries', 'retry_backoff', 'timeout' ] as $property ) {
			$this->setExpectedIncorrectUsage( Job_With_Legacy_Queue_Properties::class . "::\${$property}" );
		}

		Job_With_Legacy_Queue_Properties::dispatch();

		$job = new Database_Job( Database_Job_Record::query()->first_or_fail() );

		$this->assertSame( 1, $job->get_max_attempts() );
		$this->assertSame( 0, $job->get_retry_backoff() );
		$this->assertSame( 600, $job->get_timeout() );
	}

	public function test_job_dispatch_anonymous(): void {
		$_SERVER['__closure_job'] = false;

		dispatch( static function() {
			$_SERVER['__closure_job'] = true;
		} );

		// Assert the serialize queue post exists.
		// TODO: Add check for the serialized closure.
		$this->assertDatabaseHas( 'mantle_queue', [
			'queue'  => 'default',
			'status' => Status::PENDING->value,
		] );

		$this->dispatch_queue();

		$this->assertTrue( $_SERVER['__closure_job'] );

		$this->assertDatabaseDoesNotHave( 'mantle_queue', [ 'queue' => 'default', 'status' => Status::PENDING->value ] );
	}

	public function test_job_dispatch_anonymous_failure(): void {
		$_SERVER['__closure_job'] = false;
		$_SERVER['__failed_run']  = false;

		app()['events']->listen(
			Job_Failed::class,
			static fn () => $_SERVER['__failed_run'] = true,
		);

		dispatch(
			static fn () => throw new RuntimeException( 'Something went wrong' ),
		)->catch( static fn () => $_SERVER['__failed_run'] = true );

		// Assert the serialize queue post exists.
		// TODO: Add check for the serialized closure.
		$this->assertDatabaseHas( 'mantle_queue', [
			'queue'  => 'default',
			'status' => Status::PENDING->value,
		] );

		$this->dispatch_queue();

		$this->assertFalse( $_SERVER['__closure_job'] );
		$this->assertTrue( $_SERVER['__failed_run'] );

		$this->assertDatabaseDoesNotHave( 'mantle_queue', [ 'queue' => 'default', 'status' => Status::PENDING->value ] );
	}

	public function test_dispatch_job_delay(): void {
		$_SERVER['__example_job'] = false;

		$start = now()->addMonth();

		Example_Job::dispatch()->delay( $start );

		$this->assertDatabaseHas( 'mantle_queue', [
			'queue'  => 'default',
			'status' => Status::PENDING->value,
			'scheduled_date_gmt' => $start->toDateTimeString(),
		] );

		$this->dispatch_queue();

		$this->assertFalse( $_SERVER['__example_job'] );

		$this->assertDatabaseHas(
			'mantle_queue',
			[
				'queue' => 'default',
				'status' => Status::PENDING->value,
				'available_at_gmt' => $start->toDateTimeString(),
			],
		);
	}

	public function test_dispatch_to_named_queue_schedules_that_queue(): void {
		Example_Job::dispatch()->on_queue( 'emails' );

		app()->make( Database_Scheduler::class )->schedule_on_shutdown();

		$this->assertTrue( Database_Scheduler::get_scheduled_count( 'emails' ) > 0 );
		$this->assertSame( 0, Database_Scheduler::get_scheduled_count( 'default' ) );
	}

	public function test_retry_schedules_the_queue_the_job_is_stored_in(): void {
		app()->make( Database_Queue_Provider::class )->push( new Example_Job(), 'high' );

		( new Database_Job( Database_Job_Record::query()->first_or_fail() ) )->retry();

		app()->make( Database_Scheduler::class )->schedule_on_shutdown();

		$this->assertTrue( Database_Scheduler::get_scheduled_count( 'high' ) > 0 );
		$this->assertSame( 0, Database_Scheduler::get_scheduled_count( 'default' ) );
	}

	public function test_dispatch_with_future_delay_schedules_run_for_when_it_is_available(): void {
		Example_Job::dispatch()->delay( 3600 );

		app()->make( Database_Scheduler::class )->schedule_on_shutdown();

		$this->assertCronCount( Database_Scheduler::EVENT, 1 );
		$this->assertSame( 0, Database_Scheduler::get_scheduled_count( 'default', time() + 60 ) );
	}

	public function test_lock_times_are_stored_in_utc_on_non_utc_sites(): void {
		update_option( 'timezone_string', 'America/New_York' );

		Example_Job::dispatch();

		$record = Database_Job_Record::query()->where( 'status', Status::PENDING->value )->first_or_fail();

		$this->assertEqualsWithDelta( time(), Carbon::parse( $record->created_date_gmt, 'UTC' )->getTimestamp(), 5 );

		$this->assertTrue( $record->claim( now()->addMinutes( 10 ) ) );
		$this->assertTrue( $record->is_locked() );
		$this->assertTrue( Database_Job_Record::find( $record->id )?->is_locked() );
	}

	public function test_job_that_keeps_crashing_its_worker_is_failed(): void {
		$_SERVER['__example_job'] = false;

		Example_Job::dispatch();

		$record = Database_Job_Record::query()->where( 'status', Status::PENDING->value )->first_or_fail();

		// Simulate a worker that claimed the job and then crashed without recording a failure.
		$record->save( [
			'status'           => Status::RUNNING->value,
			'attempts'         => 1,
			'available_at_gmt' => now( 'UTC' )->subMinutes( 15 )->toDateTimeString(),
		] );

		$this->dispatch_queue();

		$this->assertFalse( $_SERVER['__example_job'] );
		$this->assertSame( Status::FAILED->value, Database_Job_Record::find( $record->id )?->status );
	}

	public function test_job_that_crashed_its_worker_runs_its_failure_handlers(): void {
		$_SERVER['__failed_run'] = 0;
		$_SERVER['__failed_event'] = 0;

		app()['events']->listen(
			Job_Failed::class,
			static function (): void {
				$_SERVER['__failed_event']++;
			},
		);

		Job_To_Fail::dispatch();

		Database_Job_Record::query()->first_or_fail()->save( [
			'status'           => Status::RUNNING->value,
			'attempts'         => 1,
			'available_at_gmt' => now( 'UTC' )->subMinutes( 15 )->toDateTimeString(),
		] );

		$this->dispatch_queue();

		$this->assertSame( 1, $_SERVER['__failed_run'] );
		$this->assertSame( 1, $_SERVER['__failed_event'] );
		$this->assertDatabaseHas( 'mantle_queue', [ 'status' => Status::FAILED->value ], 1 );
	}

	public function test_throwing_failed_handler_does_not_abort_the_batch(): void {
		$_SERVER['__example_job'] = false;

		$reported = new \ArrayObject();

		$handler = Mockery::mock( ExceptionHandler::class );
		$handler->shouldReceive( 'report' )->andReturnUsing( static fn ( Throwable $e ) => $reported->append( $e ) );

		app()->instance( ExceptionHandler::class, $handler );

		Job_With_Throwing_Failed_Handler::dispatch();
		Example_Job::dispatch();

		$this->dispatch_queue();

		$this->assertTrue( $_SERVER['__example_job'] );
		$this->assertDatabaseHas( 'mantle_queue', [ 'status' => Status::FAILED->value ], 1 );
		$this->assertDatabaseHas( 'mantle_queue', [ 'status' => Status::COMPLETED->value ], 1 );
		$this->assertCount( 1, $reported );
		$this->assertStringContainsString( 'handler', (string) Database_Job_Record::query()->where( 'status', Status::FAILED->value )->first_or_fail()->log );
	}

	public function test_job_whose_class_no_longer_exists_is_failed(): void {
		Example_Job::dispatch();

		$record = Database_Job_Record::query()->first_or_fail();

		$record->save( [
			'action' => str_replace( Example_Job::class, 'Mantle\\Tests\\Queue\\Removed_Job', $record->action ),
			'type'   => 'Mantle\\Tests\\Queue\\Removed_Job',
		] );

		$this->dispatch_queue();

		$record = $record->refresh();

		$this->assertNotNull( $record );
		$this->assertSame( Status::FAILED->value, $record->status );
		$this->assertStringContainsString( 'Removed_Job', (string) $record->log );
		$this->assertSame( 'Mantle\\Tests\\Queue\\Removed_Job', $record->job()->get_id() );
	}

	public function test_claimed_job_that_never_started_is_not_failed_on_reclaim(): void {
		$_SERVER['__example_job'] = false;

		Example_Job::dispatch();

		// A worker claimed the job in a batch, then crashed before reaching it.
		app()['queue']->get_provider()->pop( 'default', 1 );

		Database_Job_Record::query()->first_or_fail()->save( [
			'available_at_gmt' => now( 'UTC' )->subMinutes( 15 )->toDateTimeString(),
		] );

		$this->dispatch_queue();

		$this->assertTrue( $_SERVER['__example_job'] );
	}

	public function test_job_reclaimed_by_another_worker_is_skipped(): void {
		$_SERVER['__example_job'] = false;

		Example_Job::dispatch();

		$job = app()['queue']->get_provider()->pop( 'default', 1 )->first();

		$this->assertNotNull( $job );

		// Another worker reclaims the job after this worker's lock expired.
		Database_Job_Record::query()->first_or_fail()->save( [
			'available_at_gmt' => now( 'UTC' )->addHour()->toDateTimeString(),
		] );

		$this->assertFalse( $job->reserve() );
	}

	public function test_job_with_a_long_class_name_can_be_dispatched(): void {
		$_SERVER['__example_job'] = false;

		Job_With_An_Exceptionally_Long_Class_Name_For_Testing_The_Type_Column::dispatch();

		$this->dispatch_queue();

		$this->assertTrue( $_SERVER['__example_job'] );
	}

	public function test_job_count_assertion_only_counts_that_job(): void {
		Example_Job::dispatch();
		Job_To_Fail::dispatch();

		$this->assertJobQueued( Example_Job::class, count: 1 );
	}

	public function test_saving_a_record_without_changes_does_not_throw(): void {
		Example_Job::dispatch();

		$record = Database_Job_Record::query()->first_or_fail();

		$this->assertTrue( $record->save() );
		$this->assertTrue( $record->save( [ 'status' => $record->status ] ) );
	}

	public function test_where_with_an_array_value_queries_with_in(): void {
		Example_Job::dispatch();

		$this->assertSame( 1, Database_Job_Record::query()->where( 'status', [ Status::PENDING->value, Status::FAILED->value ] )->count() );
		$this->assertSame( 0, Database_Job_Record::query()->where( 'status', [ Status::FAILED->value ] )->count() );
		$this->assertSame( 0, Database_Job_Record::query()->whereIn( 'status', [] )->count() );
	}

	public function test_dispatch_inside_switch_to_blog_uses_that_sites_table(): void {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Requires multisite.' );
		}

		global $wpdb;

		$blog_id = static::factory()->blog->create();

		$this->assertIsInt( $blog_id );

		switch_to_blog( $blog_id );

		Example_Job::dispatch();

		$this->assertSame( $wpdb->prefix . 'mantle_queue', $wpdb->mantle_queue );
		$this->assertSame( 1, Database_Job_Record::query()->count() );

		restore_current_blog();

		$this->assertSame( 0, Database_Job_Record::query()->count() );
	}

	public function test_dispatch_inside_switch_to_blog_schedules_on_that_site(): void {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Requires multisite.' );
		}

		global $wpdb;

		$blog_id = static::factory()->blog->create();

		$this->assertIsInt( $blog_id );

		switch_to_blog( $blog_id );

		// Simulate a site that has not booted the framework since the queue table was added.
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}mantle_queue" ); // phpcs:ignore WordPress.DB
		delete_option( 'mantle_queue_db_version' );

		Example_Job::dispatch();

		$this->assertSame( 1, Database_Job_Record::query()->count() );

		restore_current_blog();

		app()->make( Database_Scheduler::class )->schedule_on_shutdown();

		$this->assertSame( 0, Database_Scheduler::get_scheduled_count( 'default' ) );

		switch_to_blog( $blog_id );

		$this->assertSame( 1, Database_Scheduler::get_scheduled_count( 'default' ) );

		restore_current_blog();
	}

	public function test_cleanup_deletes_legacy_post_jobs(): void {
		$post_id = static::factory()->post->create( [
			'post_type'   => 'mantle_queue',
			'post_status' => 'queue_pending',
		] );

		$this->command( 'mantle queue:cleanup', [ '--legacy' => true ] )
			->assertOk()
			->assertOutputContains( 'Deleted 1 job.' );

		$this->assertNull( get_post( $post_id ) );
	}

	public function test_run_command_count_option(): void {
		Example_Job::dispatch();
		Example_Job::dispatch();
		Example_Job::dispatch();

		$this->command( 'mantle queue:run', [ '--count' => 3 ] )->assertOk();

		$this->assertDatabaseHas( 'mantle_queue', [ 'queue' => 'default', 'status' => Status::COMPLETED->value ], 3 );
	}

	public function test_queue_delay_configuration(): void {
		app()['config']->set( 'queue.wordpress.delay', 120 );

		Example_Job::dispatch();

		app()->make( Database_Scheduler::class )->schedule_on_shutdown();

		$timestamps = [];

		foreach ( (array) _get_cron_array() as $timestamp => $hooks ) {
			if ( isset( $hooks[ Database_Scheduler::EVENT ] ) ) {
				$timestamps[] = $timestamp;
			}
		}

		$this->assertNotEmpty( $timestamps );
		$this->assertGreaterThanOrEqual( time() + 110, min( $timestamps ) );
	}

	public function test_job_string_properties_keep_their_backslashes(): void {
		$_SERVER['__slashed_job'] = null;

		$job = new Slashed_Job( 'Mantle\\Tests\\Example' );

		dispatch( $job );

		$this->assertSame( 'Mantle\\Tests\\Example', $job->value );

		$this->dispatch_queue();

		$this->assertSame( 'Mantle\\Tests\\Example', $_SERVER['__slashed_job'] );
	}
}

class Slashed_Job implements Job, Can_Queue {
	use Queueable, Dispatchable;

	public function __construct( public string $value ) {}

	public function handle(): void {
		$_SERVER['__slashed_job'] = $this->value;
	}
}

class Example_Job implements Job, Can_Queue {
	use Queueable, Dispatchable;

	public function handle(): void {
		$_SERVER['__example_job'] = true;
	}
}

class Job_To_Fail implements Job, Can_Queue {
	use Queueable, Dispatchable;

	public function handle(): void {
		throw new RuntimeException( 'Something went wrong' );
	}

	public function failed(): void {
		$_SERVER['__failed_run']++;
	}
}

#[Tries( 3 )]
#[RetryBackoff( 30 )]
#[Timeout( 120 )]
class Job_To_Fail_Retry extends Job_To_Fail {}

class Job_Inheriting_Queue_Attributes extends Job_To_Fail_Retry {}

#[Tries( 5 )]
class Job_Overriding_Queue_Attributes extends Job_To_Fail_Retry {}

class Job_With_Legacy_Queue_Properties extends Job_To_Fail {
	public int $tries = 3;

	public int $retry_backoff = 30;

	public int $timeout = 120;
}

class Job_With_An_Exceptionally_Long_Class_Name_For_Testing_The_Type_Column extends Example_Job {}

class Job_With_Throwing_Failed_Handler extends Job_To_Fail {
	public function failed(): void {
		throw new RuntimeException( 'The failure handler broke.' );
	}
}

class Job_With_Markup implements Job, Can_Queue {
	use Queueable, Dispatchable;

	public function __construct( public string $value ) {}

	public function handle(): void {
		throw new RuntimeException( $this->value );
	}
}
