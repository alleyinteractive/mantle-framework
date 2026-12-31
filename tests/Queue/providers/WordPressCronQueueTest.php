<?php
namespace Mantle\Tests\Queue\Providers;

use Mantle\Contracts\Queue\Can_Queue;
use Mantle\Contracts\Queue\Job;
use Mantle\Database\Model\Model_Exception;
use Mantle\Queue\Dispatchable;
use Mantle\Queue\Events\Job_Failed;
use Mantle\Queue\Providers\WordPress\Admin\Queue_Job_Admin_Page;
use Mantle\Queue\Providers\WordPress\Meta_Key;
use Mantle\Queue\Providers\WordPress\Post_Status;
use Mantle\Queue\Providers\WordPress\Provider;
use Mantle\Queue\Providers\WordPress\Queue_Record;
use Mantle\Queue\Providers\WordPress\Scheduler;
use Mantle\Queue\Queueable;
use Mantle\Scheduling\Schedule;
use Mantle\Testing\Concerns\Refresh_Database;
use Mantle\Testing\FrameworkTestCase;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;

use function Mantle\Queue\dispatch;

/**
 * WordPress Cron Queue Provider Test
 *
 * @group queue
 * @group wordpress-queue
 */
#[Group( 'queue' )]
#[Group( 'wordpress-queue' )]
class WordPressCronQueueTest extends FrameworkTestCase {
	use Refresh_Database;

	protected function setUp(): void {
		parent::setUp();

		Provider::register_data_types();
	}

	public function test_cron_action(): void {
		$this->assertTrue( has_action( Scheduler::EVENT ) );
	}

	public function test_run_command_count_option(): void {
		$command = new \Mantle\Queue\Console\Run_Command();

		$this->assertTrue( $command->getDefinition()->getOption( 'count' )->acceptValue() );

		Example_Job::dispatch( false );
		Example_Job::dispatch( false );
		Example_Job::dispatch( false );

		$command->set_container( app() );
		$command->run(
			new \Symfony\Component\Console\Input\ArrayInput( [ '--count' => '3' ], $command->getDefinition() ),
			new \Symfony\Component\Console\Output\NullOutput(),
		);

		$this->assertCount(
			3,
			get_posts(
				[
					'post_type'      => Provider::OBJECT_NAME,
					'post_status'    => Post_Status::COMPLETED->value,
					'posts_per_page' => -1,
					'fields'         => 'ids',
				]
			)
		);
	}

	public function test_queue_delay_configuration(): void {
		app()['config']->set( 'queue.wordpress.delay', 120 );

		Example_Job::dispatch( false );

		Scheduler::schedule_on_shutdown();

		$timestamps = [];

		foreach ( (array) _get_cron_array() as $timestamp => $hooks ) {
			if ( isset( $hooks[ Scheduler::EVENT ] ) ) {
				$timestamps[] = $timestamp;
			}
		}

		$this->assertNotEmpty( $timestamps );
		$this->assertGreaterThanOrEqual( time() + 110, min( $timestamps ) );
	}

	public function test_job_dispatch(): void {
		$_SERVER['__example_job'] = false;

		Example_Job::dispatch();

		$this->assertInCronQueue( Example_Job::class );
		$this->assertFalse( $_SERVER['__example_job'] );

		// Assert that the underlying queue post exists.
		$this->assertPostExists( [
			'post_type'    => Provider::OBJECT_NAME,
			'post_status'  => Post_Status::PENDING,
		] );

		// Force the cron to be dispatched which will execute the queued job.
		$this->dispatch_queue();

		$this->assertTrue( $_SERVER['__example_job'] );

		// Ensure that the queued job post was deleted.
		$this->assertPostExists( [
			'post_type'   => Provider::OBJECT_NAME,
			'post_status' => Post_Status::COMPLETED,
		] );
	}

	public function test_job_string_properties_keep_their_backslashes(): void {
		$_SERVER['__slashed_job'] = null;

		$job = new Slashed_Job( 'Mantle\\Tests\\Example' );

		dispatch( $job );

		$this->assertSame( 'Mantle\\Tests\\Example', $job->value );
		$this->assertJobQueued( $job );

		$this->dispatch_queue();

		$this->assertSame( 'Mantle\\Tests\\Example', $_SERVER['__slashed_job'] );
	}

	public function test_job_is_not_slashed_when_storing_it_fails(): void {
		$job = new Slashed_Job( 'Mantle\\Tests\\Example' );

		add_filter( 'wp_insert_post_empty_content', '__return_true' );

		try {
			( new Provider( app() ) )->push( $job );
			$this->fail( 'Expected the job insert to fail.' );
		} catch ( Model_Exception ) {
			// Expected.
		}

		$this->assertSame( 'Mantle\\Tests\\Example', $job->value );
	}

	public function test_job_dispatch_now(): void {
		$this->assertNotInCronQueue( Example_Job::class );

		$_SERVER['__example_job'] = false;

		Example_Job::dispatch_now( false );

		$this->assertTrue( $_SERVER['__example_job'] );
		$this->assertNotInCronQueue( Example_Job::class );

		$this->assertPostDoesNotExists( [
			'post_type'   => Provider::OBJECT_NAME,
			'post_status' => Post_Status::class,
		] );
	}

	public function test_job_failure(): void {
		$_SERVER['__failed_run'] = 0;

		app()['events']->listen( Job_Failed::class, static fn () => $_SERVER['__failed_run']++ );

		$this->assertNotInCronQueue( Job_To_Fail::class );

		Job_To_Fail::dispatch();

		$this->assertInCronQueue( Job_To_Fail::class );

		$this->dispatch_queue();

		$this->assertNotInCronQueue( Job_To_Fail::class );
		$this->assertSame( 2, $_SERVER['__failed_run'] );

		// Ensure that the post does not exist.
		$this->assertPostExists( [
			'post_type'   => Provider::OBJECT_NAME,
			'post_status' => Post_Status::FAILED,
		] );
	}

	public function test_job_dispatch_anonymous(): void {
		$_SERVER['__closure_job'] = false;

		dispatch( static function() {
			$_SERVER['__closure_job'] = true;
		} );

		// Assert the serialize queue post exists.
		$this->assertPostExists( [
			'post_type'    => Provider::OBJECT_NAME,
			'post_status'  => Post_Status::PENDING->value,
			'meta_key'     => '_mantle_queue',
			'meta_value'   => 'SerializableClosure',
			'meta_compare' => 'LIKE',
		] );

		$this->dispatch_queue();

		$this->assertTrue( $_SERVER['__closure_job'] );

		$this->assertPostDoesNotExists( [
			'post_type'    => Provider::OBJECT_NAME,
			'meta_key'     => '_mantle_queue',
			'meta_value'   => 'SerializableClosure',
			'meta_compare' => 'LIKE',
			'post_status'  => [
				Post_Status::PENDING,
				Post_Status::FAILED,
			],
		] );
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
		$this->assertPostExists( [
			'post_status'  => Post_Status::PENDING,
			'post_type'    => Provider::OBJECT_NAME,
			'meta_key'     => '_mantle_queue',
			'meta_value'   => 'SerializableClosure',
			'meta_compare' => 'LIKE',
		] );

		$this->dispatch_queue();

		$this->assertFalse( $_SERVER['__closure_job'] );
		$this->assertTrue( $_SERVER['__failed_run'] );

		$this->assertPostExists( [
			'post_status'  => Post_Status::FAILED,
			'post_type'    => Provider::OBJECT_NAME,
			'meta_key'     => '_mantle_queue',
			'meta_value'   => 'SerializableClosure',
			'meta_compare' => 'LIKE',
		] );
	}

	public function test_dispatch_job_delay(): void {
		$_SERVER['__example_job'] = false;

		$start = now()->addMonth();

		Example_Job::dispatch()->delay( $start );

		$this->assertPostExists( [
			'post_date'    => $start->toDateTimeString(),
			'post_status'  => Post_Status::PENDING,
			'post_type'    => Provider::OBJECT_NAME,
			'meta_key'     => '_mantle_queue',
		] );

		$this->dispatch_queue();

		$this->assertFalse( $_SERVER['__example_job'] );

		$this->assertPostExists( [
			'post_date'    => $start->toDateTimeString(),
			'post_status'  => Post_Status::PENDING,
			'post_type'    => Provider::OBJECT_NAME,
			'meta_key'     => '_mantle_queue',
		] );
	}

	public function test_schedule_multiple_queue_workers(): void {
		app()['config']->set( 'queue.max_concurrent_batches', 10 );
		app()['config']->set( 'queue.batch_size', 10 );

		for ( $i = 0; $i < 100; $i++ ) {
			Example_Job::dispatch();
		}

		// Fire the "shutdown" event to schedule the queue jobs.
		Scheduler::schedule_on_shutdown();

		// With max_concurrent_batches set to 10 and 100 jobs dispatched, we should
		// have 10 queue jobs scheduled to run.
		$this->assertSame( 10, Scheduler::get_scheduled_count() );

		$this->dispatch_queue( 100 );

		Scheduler::schedule_on_shutdown();

		// Ensure the scheduled jobs are cleaned up.
		$this->assertSame( 0, Scheduler::get_scheduled_count() );
	}

	public function test_schedule_does_not_overschedule_when_underutilized(): void {
		// With a large batch size and concurrency ceiling but only a single pending
		// job, the scheduler should schedule a single batch and not fill the ceiling.
		app()['config']->set( 'queue.max_concurrent_batches', 5 );
		app()['config']->set( 'queue.batch_size', 100 );

		Example_Job::dispatch();

		Scheduler::schedule_on_shutdown();

		$this->assertSame( 1, Scheduler::get_scheduled_count() );
	}

	public function test_failed_job(): void {
		$_SERVER['__failed_run'] = 0;

		Job_To_Fail::dispatch();

		$this->assertInCronQueue( Job_To_Fail::class );

		$this->dispatch_queue();

		$this->assertNotInCronQueue( Job_To_Fail::class );
		$this->assertSame( 1, $_SERVER['__failed_run'] );

		$this->assertPostExists( [
			'post_type'    => Provider::OBJECT_NAME,
			'post_status'  => Post_Status::FAILED,
		] );

		$this->dispatch_queue();
	}

	public function test_admin_escapes_job_arguments_and_log(): void {
		require_once ABSPATH . 'wp-admin/includes/admin.php';

		$this->acting_as( 'administrator' );
		set_current_screen( 'tools_page_mantle-queue' );

		Job_With_Markup::dispatch( '<img src=x onerror=alert(1)>' );

		$this->dispatch_queue();

		$record = Queue_Record::query()->where( 'post_status', Post_Status::FAILED->value )->first();

		$this->assertInstanceOf( Queue_Record::class, $record );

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

	public function test_retry_failed_job(): void {
		$_SERVER['__failed_run'] = 0;

		Job_To_Fail_Retry::dispatch();

		$this->assertInCronQueue( Job_To_Fail_Retry::class );

		$this->dispatch_queue();

		// First failure.
		$this->assertSame( 1, $_SERVER['__failed_run'] );
		$this->assertInCronQueue( Job_To_Fail_Retry::class );

		$this->dispatch_queue();

		// Ensure it didn't run (it should be delayed 30 seconds).
		$this->assertSame( 1, $_SERVER['__failed_run'] );
		$this->assertInCronQueue( Job_To_Fail_Retry::class );
	}

	public function test_schedule_next_run_after_complete(): void {
		// Limit the queue batch size.
		app()['config']->set( 'queue.batch_size', 5 );

		for ( $i = 0; $i < 8; $i++ ) {
			Example_Job::dispatch();
		}

		$this->assertJobQueued( Example_Job::class, [], 'default' );

		// Ensure the next job is scheduled.
		Scheduler::schedule_on_shutdown();
		$this->assertInCronQueue( Scheduler::EVENT, null );

		$this->dispatch_queue( 2 );

		$this->assertJobQueued( Example_Job::class, [], 'default' );

		// Ensure the next job is scheduled.
		Scheduler::schedule_on_shutdown();
		$this->assertInCronQueue( Scheduler::EVENT, null );

		$this->dispatch_queue( 6 );

		$this->assertJobNotQueued( Example_Job::class, [], 'default' );

		// Ensure the next job is not scheduled.
		Scheduler::schedule_on_shutdown();
		$this->assertNotInCronQueue( Scheduler::EVENT, null );
	}

	public function test_cleanup_completed_jobs(): void {
		app()['config']->set( 'queue.delete_after', 60 * 60 * 24 );

		$record = Queue_Record::create( [
			'post_status' => Post_Status::COMPLETED->value,
			'post_date' => now()->subMonth()->format( 'Y-m-d H:i:s' ),
		] );

		// Create a valid queue job that shouldn't be deleted.
		Example_Job::dispatch();

		// Perform the scheduled cleanup manually.
		$this->command( 'mantle queue:cleanup' );

		// Ensure that the expired queue job was deleted.
		$this->assertEmpty( get_post( $record->ID ) );

		// Assert that the queue post still exists.
		$this->assertPostExists( [
			'post_type'    => Provider::OBJECT_NAME,
			'post_status'  => Post_Status::PENDING,
		] );

		$this->assertInCronQueue( Example_Job::class );
	}

	public function test_cron_event_count_assertions(): void {
		for ( $i = 0; $i < 5; $i++ ) {
			wp_schedule_single_event( time() + $i, 'example_hook', [ $i ] );
		}

		$this->assertCronCount( 'example_hook', 5 );
	}

	public function test_dispatch_after_response(): void {
		$_SERVER['__example_job'] = false;

		dispatch( static fn () => $_SERVER['__example_job'] = true )->after_response();

		$this->assertFalse( $_SERVER['__example_job'] );

		app()->terminate();

		$this->assertTrue( $_SERVER['__example_job'] );
	}
}

class Example_Job implements Job, Can_Queue {
	use Queueable, Dispatchable;

	public function __construct( public bool $assert = true ) {}

	public function handle(): void {
		$_SERVER['__example_job'] = true;

		if ( ! $this->assert ) {
			return;
		}

		// Fetch the job post.
		$jobs = get_posts(
			[
				'fields'         => 'ids',
				'post_status'    => Post_Status::RUNNING->value,
				'post_type'      => Provider::OBJECT_NAME,
				'posts_per_page' => 1,
			]
		);

		Assert::assertCount( 1, $jobs );
		Assert::assertGreaterThan( \time(), get_post_meta( $jobs[0], Meta_Key::LOCK_UNTIL->value, true ) );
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

class Job_To_Fail_Retry extends Job_To_Fail {
	public bool $retry = true;

	public int $retry_backoff = 30;
}

class Slashed_Job implements Job, Can_Queue {
	use Queueable, Dispatchable;

	public function __construct( public string $value ) {}

	public function handle(): void {
		$_SERVER['__slashed_job'] = $this->value;
	}
}

class Job_With_Markup implements Job, Can_Queue {
	use Queueable, Dispatchable;

	public function __construct( public string $value ) {}

	public function handle(): void {
		throw new RuntimeException( $this->value );
	}
}
