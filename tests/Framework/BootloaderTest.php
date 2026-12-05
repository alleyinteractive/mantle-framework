<?php

namespace Mantle\Tests\Framework;

use Mantle\Application\Application;
use Mantle\Facade\Route;
use Mantle\Framework\Bootloader;
use Mantle\Framework\Bootstrap\Register_Providers;
use Mantle\Http\Request;
use Mantle\Http\Response;
use Mantle\Support\Service_Provider;
use Mantle\Testing\Concerns\Interacts_With_Hooks;
use PHPUnit\Framework\TestCase;

class BootloaderTest extends TestCase {
	use Interacts_With_Hooks;

	public function setUp(): void {
		parent::setUp();

		Bootloader::clear_instance();
		Register_Providers::flush();

		$this->interacts_with_hooks_set_up();
	}

	public function tearDown(): void {
		$this->interacts_with_hooks_tear_down();

		Bootloader::clear_instance();
		Register_Providers::flush();

		parent::tearDown();
	}

	public function test_it_can_create_an_instance(): void {
		$this->assertNotNull( Bootloader::get_instance()->get_base_path() ); // @phpstan-ignore method.notFound (get_base_path is proxied to the application through Bootloader::__call)
	}

	public function test_it_set_basepath_from_env(): void {
		$_ENV['MANTLE_BASE_PATH'] = '/foo/bar';

		$this->assertSame( '/foo/bar', Bootloader::get_instance()->get_base_path() ); // @phpstan-ignore method.notFound (get_base_path is proxied to the application through Bootloader::__call)
	}

	public function test_it_can_be_used_by_helper(): void {
		$this->assertSame( Bootloader::get_instance(), bootloader() );
	}

	public function test_it_will_set_instance_on_construct(): void {
		$manager = new Bootloader();

		$this->assertSame( $manager, Bootloader::get_instance() );
	}

	public function test_it_can_bind_custom_kernel(): void {
		bootloader()
			->with_kernels( http: Testable_Http_Kernel::class )
			->boot();

		// Ensure the custom kernel was bound.
		$this->assertInstanceOf(
			Testable_Http_Kernel::class,
			app( \Mantle\Contracts\Http\Kernel::class ),
		);

		// Ensure the standard console kernel was still bound.
		$this->assertInstanceOf(
			\Mantle\Framework\Console\Kernel::class,
			app( \Mantle\Contracts\Console\Kernel::class ),
		);
	}

	public function test_it_can_boot_application(): void {
		$this->expectApplied( 'mantle_bootloader_before_boot' )->once();
		$this->expectApplied( 'mantle_bootloader_booted' )->once();

		// Path filters.
		$this->expectApplied( 'mantle_bootstrap_path' )->once()->andReturnString();
		$this->expectApplied( 'mantle_cache_path' )->andReturnString();
		$this->expectApplied( 'mantle_storage_path' )->once()->andReturnString();

		( new Bootloader() )->boot();

		$this->assertNotEmpty(
			app()->make( \Mantle\Contracts\Console\Kernel::class ),
		);

		$this->assertNotEmpty(
			app()->make( \Mantle\Contracts\Http\Kernel::class ),
		);

		$this->assertNotEmpty(
			app()->make( \Mantle\Contracts\Exceptions\Handler::class ),
		);

		$this->assertTrue( app()->has_been_bootstrapped() );
	}

	public function test_it_can_setup_routing(): void {
		add_filter( 'wp_using_themes', static fn () => true, 99 );

		bootloader()
			->with_routing(
				web: __DIR__ . '/../fixtures/routes/web.php',
				rest_api: __DIR__ . '/../fixtures/routes/rest-api.php',
			)
			->boot();

		$app = app();

		$this->assertTrue( $app->bound( 'router' ) );

		$request = Request::create( '/example-router' );

		$app->instance( 'request', $request );

		// Make the request through the kernel.
		$response = $app->make( \Mantle\Contracts\Http\Kernel::class )->send_request_through_router( $request );

		$this->assertInstanceof( Response::class, $response );
		$this->assertSame( 'Hello World', $response->getContent() );
	}

	public function test_it_can_setup_routing_closure(): void {
		bootloader()
			->with_routing(
				static function (): void {
					Route::get( '/example-closure', static fn () => 'Hello Closure' );
				}
			)
			->boot();

		$app = app();

		$this->assertTrue( $app->bound( 'router' ) );

		$request = Request::create( '/example-closure' );

		$app->instance( 'request', $request );

		// Make the request through the kernel.
		$response = $app->make( \Mantle\Contracts\Http\Kernel::class )->send_request_through_router( $request );

		$this->assertInstanceof( Response::class, $response );
		$this->assertSame( 'Hello Closure', $response->getContent() );
	}

	public function test_it_can_setup_routing_with_discovery(): void {
		add_filter( 'wp_using_themes', static fn () => true, 99 );

		bootloader()
			->with_routing(
				callback: static function (): void {
					Route::get( '/example-shared', static fn () => 'from file' )->name( 'file.shared' )->without_middleware( '*' );
				},
				discover: [ __DIR__ . '/Fixtures/Discovered_Routes' ],
			)
			->boot();

		$app = app();

		$this->assertTrue( $app->bound( \Mantle\Http\Routing\Route_Discovery::class ) );
		$this->assertStringEndsWith( '/example-discovered', $app['url']->route( 'discovered' ) );

		$kernel = $app->make( \Mantle\Contracts\Http\Kernel::class );

		$request = Request::create( '/example-discovered' );
		$app->instance( 'request', $request );
		$this->assertSame( 'Hello Discovered', $kernel->send_request_through_router( $request )->getContent() );

		// Routes from files are registered before discovered routes and match first.
		$request = Request::create( '/example-shared' );
		$app->instance( 'request', $request );
		$this->assertSame( 'from file', $kernel->send_request_through_router( $request )->getContent() );
	}

	public function test_it_does_not_discover_routes_by_default(): void {
		bootloader()->with_routing()->boot();

		$this->assertFalse( app()->bound( \Mantle\Http\Routing\Route_Discovery::class ) );
	}

	public function test_it_can_setup_providers(): void {
		$_SERVER['__test_service_provider_register__'] = false;
		$_SERVER['__test_service_provider_boot__']    = false;

		$manager = new Bootloader();
		$manager->with_providers( [ Test_Service_Provider::class ] );

		$manager->boot();

		$this->assertTrue( $_SERVER['__test_service_provider_register__'] );
		$this->assertTrue( $_SERVER['__test_service_provider_boot__'] );
	}

	public function test_it_can_setup_config(): void {
		( new Bootloader() )
			->with_config( [
				'app' => [
					'merged' => 'value',
					'debug' => false,
				],
			] )
			->boot();

		$this->assertSame( 'value', config( 'app.merged' ) );
		$this->assertFalse( config( 'app.debug' ) );
	}
}

class Testable_Http_Kernel implements \Mantle\Contracts\Http\Kernel {
	/**
	 * Run the HTTP Application.
	 *
	 * @param Request $request Request object.
	 */
	public function handle( Request $request ): void {
		$_SERVER['__testable_http_kernel__'] = $request;
	}

	/**
	 * Terminate the HTTP request.
	 *
	 * @param mixed    $response Response object.
	 * @return void
	 */
	public function terminate( mixed $response = null ): void {
		$_SERVER['__testable_http_kernel_terminate__'] = $response;
	}
}

class Test_Service_Provider extends Service_Provider {
	public function register(): void {
		$_SERVER['__test_service_provider_register__'] = true;
	}

	public function boot(): void {
		$_SERVER['__test_service_provider_boot__'] = true;
	}
}
