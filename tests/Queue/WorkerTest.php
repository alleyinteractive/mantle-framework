<?php
namespace Mantle\Tests\Queue;

use Mantle\Application\Application;
use Mantle\Config\Repository;
use Mantle\Contracts\Queue\Provider;
use Mantle\Queue\Queue_Service_Provider;
use Mantle\Queue\Events;
use Mantle\Queue\Jobs\Database_Job;
use Mantle\Support\Collection;
use Mockery as m;
use Mockery\MockInterface;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use PHPUnit\Framework\Attributes\Group;

use function Mantle\Support\Helpers\collect;

#[Group( 'queue' )]
class WorkerTest extends MockeryTestCase {

	/**
	 * Application instance.
	 */
	protected Application $app;

	protected function setUp(): void {
		parent::setUp();

		$config = new Repository(
			[
				'queue' => [
					'default' => 'test',
				],
			]
		);

		$this->app = new Application();
		$this->app->instance( 'config', $config );

		// Load the queue service provider manually.
		$queue_provider = new Queue_Service_Provider( $this->app );
		$queue_provider->register();
		$queue_provider->boot();

		// Register the testable provider.
		$this->app['queue']->add_provider( 'test', Testable_Provider::class );

		// Remove the conflicting events from the previous runs.
		remove_all_filters( Events\Job_Processed::class );
		remove_all_filters( Events\Job_Processing::class );
		remove_all_filters( Events\Run_Complete::class );
		remove_all_filters( Events\Run_Start::class );
	}

	public function test_event_fire(): void {
		$this->app['queue']->get_provider( 'test' )->push( $this->get_mock_job( 1 ) );
		$this->app['queue']->get_provider( 'test' )->push( $this->get_mock_job( 2 ) );
		$this->app['queue']->get_provider( 'test' )->push( $this->get_mock_job( 3 ) );

		$this->app['queue.worker']->run( 3 );
	}

	public function test_event_listener(): void {
		$events_fired = [];
		$callback     = static function( $event ) use ( &$events_fired ) {
			$events_fired[] = get_class( $event );
		};

		$this->app['events']->listen( Events\Run_Start::class, $callback );
		$this->app['events']->listen( Events\Job_Processing::class, $callback );
		$this->app['events']->listen( Events\Job_Processed::class, $callback );
		$this->app['events']->listen( Events\Run_Complete::class, $callback );

		$this->app['queue']->get_provider( 'test' )->push( $this->get_mock_job( 1 ) );
		$this->app['queue']->get_provider( 'test' )->push( $this->get_mock_job( 2 ) );
		$this->app['queue.worker']->run( 2 );

		$this->assertCount( 6, $events_fired );
		$this->assertSame(
			[
				Events\Run_Start::class,
				Events\Job_Processing::class,
				Events\Job_Processed::class,
				Events\Job_Processing::class,
				Events\Job_Processed::class,
				Events\Run_Complete::class,
			],
			$events_fired
		);
	}

	protected function get_mock_job( int $id, bool $should_run = true ): Database_Job&MockInterface {
		$mock_job = m::mock( Database_Job::class );

		if ( $should_run ) {
			$mock_job->shouldReceive( 'reserve' )->once()->andReturn( true );
			$mock_job->shouldReceive( 'fire' )->once()->andReturn( true );
			$mock_job->shouldReceive( 'completed' )->once();
			$mock_job->shouldReceive( 'has_failed' )->once()->andReturn( false );
			$mock_job->shouldNotReceive( 'failed' );
		}

		$mock_job->shouldReceive( 'get_id' )->andReturn( $id );

		return $mock_job;
	}
}

class Testable_Provider implements Provider {
	/**
	 * @var array<int, mixed>
	 */
	protected array $jobs = [];

	/**
	 * Push a job to the queue.
	 *
	 * @param mixed $job Job instance.
	 * @return bool
	 */
	public function push( mixed $job, ?string $queue = null ): bool {
		$this->jobs[] = $job;
		return true;
	}

	/**
	 * Get the next set of jobs in the queue.
	 *
	 * @param string $queue Queue name, optional.
	 * @param int    $count Number of items to return.
	 * @return Collection
	 */
	public function pop( ?string $queue = null, int $count = 1 ): Collection {
		return collect(
			array_slice( $this->jobs, 0, $count )
		);
	}

	public function size( ?string $queue = null ): int {
		return count( $this->jobs );
	}

	/**
	 * Retrieve the number of pending jobs in the queue.
	 *
	 * @param string|null $queue Queue name, optional.
	 * @param string|null $type  Only count jobs of this type (class name), optional.
	 * @return int
	 */
	public function pending_size( ?string $queue = null, ?string $type = null ): int {
		// In this mock, pending size is the same as total size.
		return count( $type ? array_filter( $this->jobs, fn ( $job ) => get_debug_type( $job ) === $type ) : $this->jobs );
	}

	/**
	 * Check if a job is in the queue.
	 *
	 * @param mixed  $job Job instance.
	 * @param string $queue Queue to compare against.
	 * @return bool
	 */
	public function in_queue( mixed $job, ?string $queue = null ): bool {
		return false;
	}
}
