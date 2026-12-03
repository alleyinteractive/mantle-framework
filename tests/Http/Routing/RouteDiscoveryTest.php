<?php
namespace Mantle\Tests\Http\Routing;

use LogicException;
use Mantle\Framework\Console\Route_Cache_Command;
use Mantle\Framework\Console\Route_Clear_Command;
use Mantle\Http\Request;
use Mantle\Http\Routing\Route_Discovery;
use Mantle\Http\Routing\Route_Registrar;
use Mantle\Http\Routing\Router;
use Mantle\Testing\FrameworkTestCase;
use Mantle\Tests\Http\Routing\Fixtures\Discovery\Book_Controller;
use Mantle\Tests\Http\Routing\Fixtures\Discovery\Header_Middleware;
use Mantle\Tests\Http\Routing\Fixtures\Discovery\Nested\Child_Controller;
use Mantle\Tests\Http\Routing\Fixtures\Discovery\Rest_Book_Controller;

use function Mantle\Support\Helpers\collect;

class RouteDiscoveryTest extends FrameworkTestCase {
	protected string $cache_path;

	protected function setUp(): void {
		parent::setUp();

		$this->cache_path = sys_get_temp_dir() . '/mantle-route-discovery-' . uniqid() . '/routes.php';
	}

	protected function tearDown(): void {
		if ( is_file( $this->cache_path ) ) {
			unlink( $this->cache_path );
		}

		if ( is_dir( dirname( $this->cache_path ) ) ) {
			rmdir( dirname( $this->cache_path ) );
		}

		parent::tearDown();
	}

	public function test_it_reads_routes_from_controller_attributes(): void {
		$routes = collect( Route_Discovery::routes_for( Book_Controller::class ) )->key_by(
			static fn ( array $route ) => implode( '|', $route['methods'] ) . ' ' . $route['uri'],
		)->all();

		$this->assertSame(
			[
				'GET /books',
				'GET /books/{book}',
				'POST /books',
				'PUT /books/{book}',
				'PATCH /books/{book}',
				'DELETE /books/{book}',
				implode( '|', Route_Registrar::HTTP_METHODS ) . ' /books/any',
				'GET|POST /books/both',
			],
			array_keys( $routes ),
		);

		$this->assertSame(
			[
				'methods'            => [ 'GET' ],
				'uri'                => '/books/{book}',
				'action'             => [ Book_Controller::class, 'show' ],
				'name'               => 'books.show',
				'middleware'         => [ Header_Middleware::class ],
				'without_middleware' => [],
				'where'              => [ 'book' => '\d+' ],
				'rest_namespace'     => null,
			],
			$routes['GET /books/{book}'],
		);

		// The name prefix only applies to named routes.
		$this->assertSame( 'books.index', $routes['GET /books']['name'] );
		$this->assertNull( $routes['POST /books']['name'] );
		$this->assertSame( 'books.both', $routes['GET|POST /books/both']['name'] );

		$this->assertSame( [ Header_Middleware::class ], $routes['POST /books']['without_middleware'] );

		$this->assertSame(
			[ Header_Middleware::class, 'attribute-middleware', 'method-middleware' ],
			$routes['DELETE /books/{book}']['middleware'],
		);
	}

	public function test_it_reads_inherited_routes_and_class_attributes(): void {
		$routes = Route_Discovery::routes_for( Child_Controller::class );

		$this->assertCount( 1, $routes );
		$this->assertSame( '/child/ping', $routes[0]['uri'] );
		$this->assertSame( [ Child_Controller::class, 'ping' ], $routes[0]['action'] );
		$this->assertSame( [ 'base-middleware', 'child-middleware' ], $routes[0]['middleware'] );
	}

	public function test_it_reads_the_rest_namespace(): void {
		$routes = Route_Discovery::routes_for( Rest_Book_Controller::class );

		$this->assertCount( 2, $routes );
		$this->assertSame( 'discovery/v1', $routes[0]['rest_namespace'] );
		$this->assertSame( '/books', $routes[0]['uri'] );
	}

	public function test_it_discovers_controllers_within_directories(): void {
		$routes = ( new Route_Discovery( [ __DIR__ . '/Fixtures/Discovery' ] ) )->discover();

		$this->assertSame(
			[
				Book_Controller::class,
				Child_Controller::class,
				Rest_Book_Controller::class,
			],
			collect( $routes )->map( static fn ( array $route ) => $route['action'][0] )->unique()->sort()->values()->all(),
		);

		$this->assertCount( 11, $routes );
	}

	public function test_it_skips_missing_directories(): void {
		$this->assertSame( [], ( new Route_Discovery( [ __DIR__ . '/Fixtures/Missing' ] ) )->discover() );
	}

	public function test_it_registers_discovered_web_routes(): void {
		$router = $this->get_router();

		( new Route_Discovery( [ __DIR__ . '/Fixtures/Discovery' ] ) )->register( $router, rest: false );

		$response = $router->dispatch( Request::create( '/books' ) );
		$this->assertSame( 'books.index', $response?->getContent() );
		$this->assertSame( 'yes', $response->headers->get( 'X-Discovered' ) );

		$this->assertSame( 'books.show:42', $router->dispatch( Request::create( '/books/42' ) )?->getContent() );
		$this->assertSame( 'books.update:7', $router->dispatch( Request::create( '/books/7', 'PATCH' ) )?->getContent() );
		$this->assertSame( 'books.both', $router->dispatch( Request::create( '/books/both', 'POST' ) )?->getContent() );

		// Without_Middleware removes the class middleware.
		$response = $router->dispatch( Request::create( '/books', 'POST' ) );
		$this->assertSame( 'books.store', $response?->getContent() );
		$this->assertNull( $response->headers->get( 'X-Discovered' ) );

		$show = $router->get_routes()->get( 'books.show' );
		$this->assertNotNull( $show );
		$this->assertSame( '/books/{book}', $show->getPath() );
		$this->assertSame( '\d+', $show->getRequirement( 'book' ) );

		// REST routes are left to the REST registration.
		$this->assertNull( $router->get_rest_routes()->get( 'discovery/v1.get./books' ) );
	}

	public function test_it_registers_discovered_rest_routes(): void {
		( new Route_Discovery( [ __DIR__ . '/Fixtures/Discovery' ] ) )->register( app( 'router' ), rest: true );

		$this->get( rest_url( '/discovery/v1/books' ) )
			->assertOk()
			->assertJsonPath( 'discovered', true );

		$this->post( rest_url( '/discovery/v1/books' ) )
			->assertOk()
			->assertContent( json_encode( 'stored', JSON_THROW_ON_ERROR ) );

		$this->assertNull( app( 'router' )->get_routes()->get( 'books.index' ) );
	}

	public function test_it_fails_on_duplicate_route_names(): void {
		$this->expectException( LogicException::class );
		$this->expectExceptionMessage( 'Duplicate route [duplicate]' );

		( new Route_Discovery( [ __DIR__ . '/Fixtures/Duplicate_Names' ] ) )->register( $this->get_router() );
	}

	public function test_it_fails_on_duplicate_unnamed_routes(): void {
		$this->expectException( LogicException::class );
		$this->expectExceptionMessage( 'Duplicate route [get./same]' );

		( new Route_Discovery( [ __DIR__ . '/Fixtures/Duplicate_Paths' ] ) )->register( $this->get_router() );
	}

	public function test_it_fails_when_a_discovered_route_conflicts_with_a_file_route(): void {
		$router = $this->get_router();

		$router->get( '/elsewhere', static fn () => 'file' )->name( 'books.index' );

		$this->expectException( LogicException::class );
		$this->expectExceptionMessage( 'Duplicate route [books.index]' );

		( new Route_Discovery( [ __DIR__ . '/Fixtures/Discovery' ] ) )->register( $router, rest: false );
	}

	public function test_file_routes_registered_first_match_first(): void {
		$router = $this->get_router();

		$router->get( '/books/{book}', static fn () => 'from file' )->name( 'file.book' );

		( new Route_Discovery( [ __DIR__ . '/Fixtures/Discovery' ] ) )->register( $router, rest: false );

		$this->assertSame( 'from file', $router->dispatch( Request::create( '/books/42' ) )?->getContent() );
	}

	public function test_it_caches_discovered_routes(): void {
		$discovery = new Route_Discovery( [ __DIR__ . '/Fixtures/Discovery' ], $this->cache_path );

		$this->assertFalse( $discovery->is_cached() );

		$discovery->cache();

		$this->assertTrue( $discovery->is_cached() );
		$this->assertFileExists( $this->cache_path );
		$this->assertSame( $discovery->discover(), require $this->cache_path );

		$discovery->clear();

		$this->assertFalse( $discovery->is_cached() );
		$this->assertFileDoesNotExist( $this->cache_path );
	}

	public function test_it_reads_routes_from_the_cache_without_scanning(): void {
		mkdir( dirname( $this->cache_path ) );

		$cached = [
			[
				'methods'            => [ 'GET' ],
				'uri'                => '/from-cache',
				'action'             => [ Book_Controller::class, 'index' ],
				'name'               => 'cached',
				'middleware'         => [],
				'without_middleware' => [],
				'where'              => [],
				'rest_namespace'     => null,
			],
		];

		file_put_contents( $this->cache_path, '<?php return ' . var_export( $cached, true ) . ';' );

		$discovery = new Route_Discovery( [ __DIR__ . '/Fixtures/Discovery' ], $this->cache_path );

		$this->assertSame( $cached, $discovery->routes() );

		$router = $this->get_router();

		$discovery->register( $router );

		$this->assertSame( 'books.index', $router->dispatch( Request::create( '/from-cache' ) )?->getContent() );
		$this->assertNull( $router->get_routes()->get( 'books.show' ) );
	}

	public function test_route_cache_command_caches_discovered_routes(): void {
		$this->register_route_commands();

		app()->instance(
			Route_Discovery::class,
			new Route_Discovery( [ __DIR__ . '/Fixtures/Discovery' ], $this->cache_path ),
		);

		$this->command( 'mantle route:cache' )
			->assertOk()
			->assertOutputContains( 'Cached 11 discovered routes.' );

		$this->assertFileExists( $this->cache_path );
	}

	public function test_route_cache_command_fails_without_discovery(): void {
		$this->register_route_commands();

		$this->command( 'mantle route:cache' )
			->assertFailed()
			->assertOutputContains( 'Route discovery is not enabled.' );
	}

	public function test_route_clear_command_deletes_the_cache(): void {
		$this->register_route_commands();

		$discovery = new Route_Discovery( [ __DIR__ . '/Fixtures/Discovery' ], $this->cache_path );
		$discovery->cache();

		app()->instance( Route_Discovery::class, $discovery );

		$this->command( 'mantle route:clear' )->assertOk();

		$this->assertFileDoesNotExist( $this->cache_path );
	}

	protected function register_route_commands(): void {
		$kernel = app()->make( \Mantle\Framework\Console\Kernel::class );
		$kernel->register( Route_Cache_Command::class );
		$kernel->register( Route_Clear_Command::class );
	}

	protected function get_router(): Router {
		$app    = app();
		$router = new Router( $app['events'], $app );

		$app->instance( 'request', new Request() );

		return $router;
	}
}
