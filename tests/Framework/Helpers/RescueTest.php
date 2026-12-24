<?php
/**
 * RescueTest class file
 *
 * @package Mantle
 */

namespace Mantle\Tests\Framework\Helpers;

use Error;
use Mantle\Framework\Exceptions\Handler;
use Mantle\Testing\FrameworkTestCase;
use Mockery as m;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Throwable;

#[Group( 'helpers' )]
class RescueTest extends FrameworkTestCase {
	/**
	 * Exceptions passed to the exception handler.
	 *
	 * @var Throwable[]
	 */
	protected array $reported = [];

	protected function setUp(): void {
		parent::setUp();

		$this->reported = [];

		$handler = m::mock( Handler::class );
		$handler->shouldReceive( 'report' )->andReturnUsing(
			function ( Throwable $e ): void {
				$this->reported[] = $e;
			}
		);

		app()->instance( Handler::class, $handler );
	}

	/**
	 * A callback that throws the given exception.
	 *
	 * @return callable(): mixed
	 */
	protected function throwing( Throwable $e ): callable {
		return static fn () => throw $e;
	}

	public function test_it_returns_the_result_of_the_callback(): void {
		$this->assertSame( 'ok', rescue( static fn () => 'ok', 'default' ) );
		$this->assertSame( [], $this->reported );
	}

	public function test_it_returns_the_default_and_reports_when_the_callback_throws(): void {
		$exception = new RuntimeException( 'Nope' );

		$this->assertSame( 'default', rescue( $this->throwing( $exception ), 'default' ) );
		$this->assertNull( rescue( $this->throwing( $exception ) ) );
		$this->assertSame( [ $exception, $exception ], $this->reported );
	}

	public function test_it_rescues_errors_too(): void {
		$this->assertFalse( rescue( $this->throwing( new Error( 'Nope' ) ), false ) );
		$this->assertCount( 1, $this->reported );
	}

	public function test_a_default_closure_receives_the_exception(): void {
		$this->assertSame(
			'Nope',
			rescue(
				$this->throwing( new RuntimeException( 'Nope' ) ),
				static fn ( Throwable $e ) => $e->getMessage(),
			)
		);
	}

	public function test_reporting_can_be_turned_off(): void {
		$this->assertSame( 'default', rescue( $this->throwing( new RuntimeException() ), 'default', report: false ) );
		$this->assertSame( [], $this->reported );
	}

	public function test_a_report_closure_decides_from_the_exception(): void {
		$report = static fn ( Throwable $e ): bool => 'report me' === $e->getMessage();

		rescue( $this->throwing( new RuntimeException( 'expected' ) ), report: $report );
		rescue( $this->throwing( new RuntimeException( 'report me' ) ), report: $report );

		$this->assertCount( 1, $this->reported );
		$this->assertSame( 'report me', $this->reported[0]->getMessage() );
	}
}
