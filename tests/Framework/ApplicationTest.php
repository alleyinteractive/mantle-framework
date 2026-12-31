<?php
namespace Mantle\Tests\Framework;

use Mantle\Application\Application;
use Mantle\Support\Service_Provider;
use Mockery as m;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ApplicationTest extends \Mockery\Adapter\Phpunit\MockeryTestCase {
	protected function tearDown(): void {
		parent::tearDown();

		unset( $_ENV['APP_ENV'] );
	}

	public function test_environment(): void {
		$_ENV['APP_ENV'] = 'test-env';

		$app = new Application();

		$this->assertSame( 'test-env', $app->environment() );

		$_ENV['APP_ENV'] = 'another-test-env';

		$this->assertSame( 'another-test-env', $app->environment() );
	}

	public function test_is_environment(): void {
		$_ENV['APP_ENV'] = 'test-env';

		$app = new Application();

		$this->assertTrue( $app->is_environment( 'test-env', 'another-thing' ) );
		$this->assertTrue( $app->is_environment( 'test-env' ) );
		$this->assertFalse( $app->is_environment( 'not-the-correct-env' ) );
	}

	public function test_abort_404(): void {
		$app = new Application();

		$this->expectException( NotFoundHttpException::class );
		$this->expectExceptionMessage( 'Not found message' );

		$app->abort( 404, 'Not found message' );
	}

	public function test_abort_500(): void {
		$app = new Application();

		$this->expectException( HttpException::class );
		$this->expectExceptionMessage( 'Something went wrong' );

		$app->abort( 500, 'Something went wrong' );
	}

	public function test_boot_callback(): void {
		$_SERVER['__booting_callback'] = false;
		$_SERVER['__boot_callback']    = false;

		$app = new Application();
		$app->flush();
		$app->booting(
			static function() {
				$_SERVER['__booting_callback'] = microtime( true );
			}
		);

		$app->booted(
			static function() {
				$_SERVER['__boot_callback'] = microtime( true );
			}
		);

		$app->boot();

		$this->assertNotFalse( $_SERVER['__booting_callback'] );
		$this->assertNotFalse( $_SERVER['__boot_callback'] );

		// Assert that the booting callback happened before the boot one.
		$this->assertTrue( $_SERVER['__booting_callback'] <= $_SERVER['__boot_callback'] );
	}

	public function test_terminating_callback(): void {
		$_SERVER['__terminating_callback'] = false;

		$app = new Application();

		$app->flush();
		$app->terminating(
			static function (): void {
				$_SERVER['__terminating_callback'] = microtime( true );
			},
		);

		$app->terminate();

		$this->assertNotFalse( $_SERVER['__terminating_callback'] );
	}

	public function test_service_provider_instance(): void {
		$app = new Application();
		$app->register( Test_App_Service_Provider::class );

		$provider = $app->get_provider( Test_App_Service_Provider::class );
		$this->assertInstanceOf( Test_App_Service_Provider::class, $provider );

		// Ensure it is a global instance.
		$this->assertSame( $provider, $app->get_provider( Test_App_Service_Provider::class ) );
		$this->assertNull( $app->get_provider( Unregistered_App_Service_Provider::class ) );
	}

	public function test_is_running_in_console(): void {
		unset( $_ENV['APP_RUNNING_IN_CONSOLE'] );
		$this->assertFalse( ( new Application() )->is_running_in_console() );

		$_ENV['APP_RUNNING_IN_CONSOLE'] = true;

		$this->assertTrue( ( new Application() )->is_running_in_console() );

		unset( $_ENV['APP_RUNNING_IN_CONSOLE'] );
	}

	public function test_can_load_env_file(): void {
		$this->assertNull( $_ENV['ENV_VAR_FOO'] ?? null );

		$app = new Application();
		$app->environment_path( __DIR__ . '/../fixtures/config' );
		$app->environment_file( 'env-file' );
		$app->load_environment_variables();

		$this->assertSame( 'bar', environment( 'ENV_VAR_FOO' ) );
		$this->assertSame( 'bar', $_ENV['ENV_VAR_FOO'] );
		$this->assertSame( 'bar', $_SERVER['ENV_VAR_FOO'] );
	}

	public function test_can_fail_loading_config_silently(): void {
		$this->expectOutputString( '' );

		$app = new Application();
		$app->environment_path( __DIR__ . '/../fixtures/config' );
		$app->environment_file( 'fake-file' );
		$app->load_environment_variables();
	}

	public function test_invalid_env_file_does_not_expose_contents(): void {
		$log          = tempnam( sys_get_temp_dir(), 'mantle-env' );
		$previous_log = ini_set( 'error_log', $log );
		$die_args     = [];
		$die          = static function ( $message, $title, $args ) use ( &$die_args ): never {
			$die_args = [ $message, $args['response'] ];

			throw new \RuntimeException( 'wp_die' );
		};
		$die_handler  = static fn () => $die;

		add_filter( 'wp_die_handler', $die_handler, PHP_INT_MAX );

		$app = new Application();
		$app->environment_path( __DIR__ . '/../fixtures/config' );
		$app->environment_file( 'invalid-env-file' );

		$this->expectOutputString( '' );

		try {
			$app->load_environment_variables();
			$this->fail( 'Expected wp_die() to be called.' );
		} catch ( \RuntimeException $e ) {
			$this->assertSame( 'wp_die', $e->getMessage() );
			$this->assertSame( [ 'The Mantle environment file is invalid!', 500 ], $die_args );
			$this->assertStringContainsString( 'example-secret', (string) file_get_contents( $log ) );
		} finally {
			remove_filter( 'wp_die_handler', $die_handler, PHP_INT_MAX );
			ini_set( 'error_log', (string) $previous_log );
			unlink( $log );
		}
	}
}


class Test_App_Service_Provider extends Service_Provider { }

class Unregistered_App_Service_Provider extends Service_Provider { }
