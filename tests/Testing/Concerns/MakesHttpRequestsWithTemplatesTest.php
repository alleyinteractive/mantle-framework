<?php
namespace Mantle\Tests\Testing\Concerns;

use Mantle\Testing\Concerns\Reset_Server;
use Mantle\Testing\FrameworkTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

use function Mantle\Support\Helpers\terminate_request;
use function Mantle\Testing\iterate_test;

/**
 * Tests for making HTTP requests in unit tests that relate to cleaning up
 * globals (such as enqueued scripts) and ensuring that requests have a
 * header/footer.
 *
 * @group testing
 */
#[Group( 'testing' )]
class MakesHttpRequestsWithTemplatesTest extends FrameworkTestCase {
	use Reset_Server;

	/**
	 * Ensure that all HTTP requests have a header and footer. Ensures that
	 * get_header() and get_footer() work properly.
	 */
	public function test_ensure_all_requests_have_header_and_footer(): void {
		iterate_test( function (): void {
			$this->get( '/' )
				->assertOk()
				->assertQuerySelectorExists( 'html', 1 )
				->assertQuerySelectorExists( 'head', 1 )
				->assertQuerySelectorExists( 'body', 1 );
		} );
	}

	/**
	 * Test that scripts that are registered at 'wp_enqueue_scripts' are
	 * always output when a HTTP request is made multiple times in the same test.
	 */
	public function test_scripts_are_always_output_when_called_multiple_times(): void {
		add_action( 'wp_enqueue_scripts', static function (): void {
			wp_enqueue_script( 'test-script', 'https://example.com/test.js' );
			wp_add_inline_script( 'test-script', 'console.log("inline-script-test");' );
		} );

		iterate_test( function ( int $i ): void {
			$this->get( '/' )
				->assertOk()
				->assertQuerySelectorExists( 'html', 1 )
				->assertQuerySelectorExists( 'body', 1 )
				->assertElementExistsById( 'test-script-js' )
				->assertSee( 'console.log("inline-script-test");' );
		} );
	}

	public function test_template_enhancement_output_buffer_filter_runs(): void {
		if ( ! function_exists( 'wp_start_template_enhancement_output_buffer' ) ) {
			$this->markTestSkipped( 'The template enhancement output buffer requires WordPress 6.9.' );
		}

		add_filter(
			'wp_template_enhancement_output_buffer',
			static fn ( string $html ): string => str_replace( '</body>', '<p id="filtered"></p></body>', $html ),
		);

		$ob_level = ob_get_level();

		iterate_test( function () use ( $ob_level ): void {
			$this->get( '/' )
				->assertOk()
				->assertQuerySelectorExists( 'html', 1 )
				->assertElementExistsById( 'filtered' );

			$this->assertSame( $ob_level, ob_get_level() );
		} );
	}

	/**
	 * @dataProvider unclosed_output_buffer_data_provider
	 */
	#[DataProvider( 'unclosed_output_buffer_data_provider' )]
	public function test_unclosed_output_buffers_are_flushed_to_the_response( string $hook, bool $redirect ): void {
		add_action( $hook, static function () use ( $redirect ): void {
			echo 'outer ';

			ob_start( static fn ( string $output ): string => strtoupper( $output ) );

			echo 'middle ';

			ob_start( static fn ( string $output ): string => strrev( $output ) );

			echo 'renni';

			if ( $redirect ) {
				wp_redirect( home_url( '/redirected/' ) );
			}

			terminate_request();
		} );

		$ob_level = ob_get_level();
		$response = $this->get( '/' );

		$this->assertSame( $ob_level, ob_get_level() );

		$response->assertContent( 'outer MIDDLE INNER' );

		if ( $redirect ) {
			$response->assertRedirect( home_url( '/redirected/' ) );
		}
	}

	/**
	 * @return array<string, array{string, bool}>
	 */
	public static function unclosed_output_buffer_data_provider(): array {
		return [
			'exit before the template'     => [ 'wp', false ],
			'redirect before the template' => [ 'wp', true ],
			'exit in the template'         => [ 'template_redirect', false ],
			'redirect in the template'     => [ 'template_redirect', true ],
		];
	}

	public function test_unclosed_output_buffers_are_closed_for_rest_requests(): void {
		add_action( 'rest_api_init', static function (): void {
			ob_start();
		} );

		$ob_level = ob_get_level();

		$this->get( rest_url( '/wp/v2/types' ) )->assertOk()->assertJsonPathExists( 'post' );

		$this->assertSame( $ob_level, ob_get_level() );
	}
}
