<?php
namespace Mantle\Tests\Testing;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Runs a small suite in its own process to check what Mantle prints with and
 * without Laravel PAO.
 *
 * @group testing
 */
#[Group( 'testing' )]
class PaoOutputTest extends TestCase {
	public function test_only_warnings_and_test_output_print_with_pao(): void {
		$output = $this->run_fixture( [ 'PAO_FORCE' => '1' ] );

		$this->assertStringNotContainsString( 'An internal message', $output );
		$this->assertStringContainsString( 'A consumer message', $output );
		$this->assertStringContainsString( 'A consumer success message', $output );
		$this->assertStringContainsString( 'An error message', $output );
		$this->assertStringContainsString( 'mantle.invalid', $output );
		$this->assertStringNotContainsString( 'WordPress ', $output );
		$this->assertStringNotContainsString( 'PHPUnit ', $output );

		// The three consumer messages, the warning, and PAO's summary.
		$lines = array_values( array_filter( array_map( trim( ... ), explode( "\n", $output ) ) ) );

		$this->assertCount( 5, $lines, $output );
		$this->assertStringStartsWith( '{"tool":"phpunit","result":"passed","tests":1,', (string) end( $lines ), $output );
	}

	public function test_debug_mode_prints_internal_messages_with_pao(): void {
		$output = $this->run_fixture(
			[
				'PAO_FORCE'            => '1',
				'MANTLE_TESTING_DEBUG' => '1',
			]
		);

		$this->assertStringContainsString( 'An internal message', $output );
		$this->assertStringContainsString( '"tool":"phpunit","result":"passed"', $output );
	}

	public function test_output_without_pao(): void {
		$output = $this->run_fixture( [ 'PAO_DISABLE' => '1' ] );

		$this->assertStringContainsString( 'An internal message', $output );
		$this->assertStringContainsString( 'A consumer message', $output );
		$this->assertStringContainsString( 'A consumer success message', $output );
		$this->assertStringContainsString( 'An error message', $output );
		$this->assertStringContainsString( 'mantle.invalid', $output );
		$this->assertStringContainsString( 'WordPress ', $output );
		$this->assertStringNotContainsString( '"tool":"phpunit"', $output );
	}

	/**
	 * Run the fixture suite and return what it printed to stdout.
	 *
	 * The suite installs WordPress into its own tables, using the token that
	 * parallel runs use, so this run's tables are left alone.
	 *
	 * @param array<string, string> $env Environment variables to add.
	 */
	protected function run_fixture( array $env ): string {
		$root      = dirname( __DIR__, 2 );
		$inherited = getenv();

		unset( $inherited['PAO_DISABLE'], $inherited['PAO_FORCE'], $inherited['MANTLE_TESTING_DEBUG'] );

		$process = proc_open(
			[ PHP_BINARY, "{$root}/vendor/bin/phpunit", '--configuration', "{$root}/tests/fixtures/pao/phpunit.xml" ],
			[
				1 => [ 'pipe', 'w' ],
				2 => [ 'pipe', 'w' ],
			],
			$pipes,
			$root,
			[
				...$inherited,
				...$env,
				'TEST_TOKEN' => 'pao_output',
			],
		);

		$this->assertIsResource( $process );

		$output = (string) stream_get_contents( $pipes[1] );

		$errors = (string) stream_get_contents( $pipes[2] );

		fclose( $pipes[1] );
		fclose( $pipes[2] );

		$this->assertSame( 0, proc_close( $process ), $output . $errors );

		return $output;
	}
}
