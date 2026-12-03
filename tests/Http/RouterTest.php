<?php

namespace Mantle\Tests\Http;

use Mantle\Application\Application;
use Mantle\Database\Attributes\Object_Name;
use Mantle\Database\Model\Post;
use Mantle\Events\Dispatcher;
use Mantle\Http\Request;
use Mantle\Http\Routing\Middleware\Substitute_Bindings;
use Mantle\Http\Routing\Router;
use Mantle\Testing\FrameworkTestCase;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;

class RouterTest extends FrameworkTestCase {
	public function test_basic_dispatching(): void {
		$router = $this->get_router();
		$router->get(
			'foo/bar',
			static function () {
				return 'hello';
			}
		);
		$this->assertSame( 'hello', $router->dispatch( Request::create( 'foo/bar', 'GET' ) )?->getContent() );

		$router = $this->get_router();
		$router->get(
			'foo/bar',
			static function () {
				return 'hello';
			}
		);
		$router->post(
			'foo/bar',
			static function () {
				return 'post hello';
			}
		);
		$this->assertSame( 'hello', $router->dispatch( Request::create( 'foo/bar', 'GET' ) )?->getContent() );
		$this->assertSame( 'post hello', $router->dispatch( Request::create( 'foo/bar', 'POST' ) )?->getContent() );

		$router = $this->get_router();
		$router->get(
			'foo/{bar}',
			static function ( $name ) {
				return $name;
			}
		);
		$this->assertSame( 'taylor', $router->dispatch( Request::create( 'foo/taylor', 'GET' ) )?->getContent() );

		$router = $this->get_router();
		$router->get(
			'foo/{file}',
			static function ( $file ) {
				return $file;
			}
		);
		$this->assertSame( 'oxygen%20', $router->dispatch( Request::create( 'http://test.com/foo/oxygen%2520', 'GET' ) )?->getContent() );

		$router = $this->get_router();
		$router->patch(
			'foo/bar',
			array(
				'as'       => 'foo',
				'callback' => static function () {
					return 'bar';
				},
			)
		);
		$this->assertSame( 'bar', $router->dispatch( Request::create( 'foo/bar', 'PATCH' ) )?->getContent() );

		$router = $this->get_router();
		$router->get( 'head/request', static fn () => 'hello' );

		$response = $router->dispatch( Request::create( 'head/request', 'HEAD' ) );

		$this->assertNotNull( $response );
		$this->assertEmpty( $response->getContent() );

		$router = $this->get_router();
		$router->any( 'any/request', static fn () => 'hello' );

		$this->assertSame( 'hello', $router->dispatch( Request::create( 'any/request', 'GET' ) )?->getContent() );
		$this->assertSame( 'hello', $router->dispatch( Request::create( 'any/request', 'POST' ) )?->getContent() );
		$response = $router->dispatch( Request::create( 'any/request', 'HEAD' ) );

		$this->assertNotNull( $response );
		$this->assertEmpty( $response->getContent() );

		$router = $this->get_router();
		$router->get(
			'foo/bar',
			static function () {
				return 'first';
			}
		);
		$router->get(
			'foo/bar',
			static function () {
				return 'second';
			}
		);
		$this->assertSame( 'second', $router->dispatch( Request::create( 'foo/bar', 'GET' ) )?->getContent() );

		$router = $this->get_router();
		$router->get(
			'foo/bar/åαф',
			static function () {
				return 'hello';
			}
		);
		$this->assertSame( 'hello', $router->dispatch( Request::create( 'foo/bar/%C3%A5%CE%B1%D1%84', 'GET' ) )?->getContent() );

		$router = $this->get_router();
		$router->get(
			'foo/bar',
			[
				'boom'     => 'auth',
				'callback' => static fn () => 'closure',
			]
		);

		$this->assertSame( 'closure', $router->dispatch( Request::create( 'foo/bar', 'GET' ) )?->getContent() );
	}

	public function testClosureMiddleware(): void {
			$router     = $this->get_router();
			$middleware = static function ( $request, $next ) {
					return 'caught';
			};
			$router->get(
				'foo/bar',
				array(
					'middleware' => $middleware,
					static function () {
						return 'hello';
					},
				)
			);
			$this->assertSame( 'caught', $router->dispatch( Request::create( 'foo/bar', 'GET' ) )?->getContent() );
	}

	public function test_route_binding(): void {
			$router = $this->get_router();
			$router->bind(
				'name',
				static function ( $value ) {
					return strtoupper( $value );
				}
			);

			$router->get(
				'foo/{name}',
				array(
					'middleware' => Substitute_Bindings::class,
					'callback'   => static function ( $name ) {
						return $name;
					},
				)
			);
			$this->assertSame( 'TAYLOR', $router->dispatch( Request::create( 'foo/taylor', 'GET' ) )?->getContent() );
	}

	public function test_model_binding(): void {
		$router = $this->get_router();
		$router->get(
			'foo/{bar}',
			array(
				'middleware' => Substitute_Bindings::class,
				'callback'   => static function ( RouteModelBindingStub $name ) {
					return $name->get( 'route_key' );
				},
			)
		);
		$router->bind_model( 'bar', RouteModelBindingStub::class );
		$this->assertSame( 'TAYLOR', $router->dispatch( Request::create( 'foo/taylor', 'GET' ) )?->getContent() );
	}

	public function test_implicit_bindings(): void {
		$router = $this->get_router();

		$router->get(
			'foo/{bar}',
			array(
				'middleware' => Substitute_Bindings::class,
				'callback'   => static function ( Routing_Test_User_Model $bar ) {
					return $bar->get( 'route_key' );
				},
			)
		);

		$router->get(
			'names/{two}/{three}',
			array(
				'middleware' => Substitute_Bindings::class,
				'callback'   => static function ( Routing_Test_User_Model $two, Routing_Test_User_Model $three ) {
					return $two->get( 'route_key' ) . '-' . $three->get( 'route_key' );
				},
			)
		);

		$this->assertSame( 'testable-name', $router->dispatch( Request::create( 'foo/testable-name', 'GET' ) )?->getContent() );
		$this->assertSame( 'secondary-name', $router->dispatch( Request::create( 'foo/secondary-name', 'GET' ) )?->getContent() );

		// Test with multiple models.
		$this->assertSame( 'first_name-last_name', $router->dispatch( Request::create( 'names/first_name/last_name', 'GET' ) )?->getContent() );
	}

	public function test_route_typehint_non_model(): void {
		$router = $this->get_router();

		$router->get(
			'example/non-binding/{who}',
			[
				'middleware' => Substitute_Bindings::class,
				'callback'   => static fn ( string $who ) => "Hello {$who}",
			],
		);

		// Test without a model typehint.
		$this->assertSame(
			'Hello sean',
			$router->dispatch( Request::create( 'example/non-binding/sean', 'GET' ) )?->getContent(),
		);
	}

	// Ensure that a route with multiple variables and a single type-hinted one
	// works properly.
	public function test_implicit_binding_multiple_variables(): void {
		$router = $this->get_router();

		$router->get(
			'{year}/{month}/{day}/{post}',
			array(
				'middleware' => Substitute_Bindings::class,
				'callback'   => static function ( $year, $month, $day, Routing_Test_Post_Model $post ) {
					return $post->name();
				},
			)
		);

		$post = static::factory()->post->create_and_get();

		$this->assertSame( $post->post_title, $router->dispatch( Request::create( 'year/month/day/' . $post->post_name, 'GET' ) )?->getContent() );
	}

	public function test_route_name_url(): void {
		$router = $this->get_router();
		$router->get(
			'/example-route-url',
			[
				'callback' => static fn () => 'response',
				'name' => 'test_route_name_url',
			]
		);

		$router->sync_routes_to_url_generator();

		$this->assertSame( home_url( '/example-route-url' ), route( 'test_route_name_url' ) );
	}

	public function test_fluent_routing(): void {
		$router = $this->get_router();

		$router->get( '/test_fluent_routing' )
			->callback( static function() {} )
			->name( 'route-name' );

		$router->get( '/test_fluent_routing_with_var/{var}' )
				->callback( static function() {} )
				->name( 'route-name-with-var' );

		$router->sync_routes_to_url_generator();

		$this->assertSame( home_url( '/test_fluent_routing' ), route( 'route-name' ) );
		$this->assertSame(
			home_url( '/test_fluent_routing_with_var/var_to_compare' ),
			route( 'route-name-with-var', [ 'var' => 'var_to_compare' ] )
		);
	}

	public function test_middleware_group_registration(): void {
		$router = $this->get_router();

		$router->middleware( Testable_Middleware_Router::class )->group(
			static fn () => $router->get( '/example-route-with-middleware', static fn () => 'The response' )->name( 'example-route' ),
		);

		$this->get( '/example-route-with-middleware' )
			->assertOk()
			->assertContent( 'The response' );

		$this->assertSame( '/example-route-with-middleware', $_SERVER['__middleware'] );
	}

	public function test_without_middleware_registration(): void {
		$_SERVER['__middleware'] = $_SERVER['closure_middleware'] = null;

		$router = $this->get_router();

		$router->middleware( Testable_Middleware_Router::class )->group(
			static fn () => $router
				->get( '/example-route-with-middleware-without', static fn () => 'The response' )
				->middleware( static function ( $request, $next ) {
					$_SERVER['closure_middleware'] = true;

					return $next( $request );
				} )
				->without_middleware( Testable_Middleware_Router::class )
		);

		$this->get( '/example-route-with-middleware-without' )
			->assertOk()
			->assertContent( 'The response' );

		$this->assertEmpty( $_SERVER['__middleware'] );
		$this->assertTrue( $_SERVER['closure_middleware'] );
	}

	public function test_without_middleware_all(): void {
		$_SERVER['__middleware'] = $_SERVER['closure_middleware'] = null;

		$router = $this->get_router();

		$router->middleware( Testable_Middleware_Router::class )->group(
			static fn () => $router
				->get( '/example-route-with-middleware-without', static fn () => 'The response' )
				->middleware( static function ( $request, $next ) {
					$_SERVER['closure_middleware'] = true;

					return $next( $request );
				} )
				->without_middleware()
		);

		$this->get( '/example-route-with-middleware-without' )
			->assertOk()
			->assertContent( 'The response' );

		$this->assertEmpty( $_SERVER['__middleware'] );
		$this->assertEmpty( $_SERVER['closure_middleware'] );
	}

	public function test_route_prefix(): void {
		$router = $this->get_router();

		$router->prefix( 'example-prefix' )->group(
			static fn () => $router->get( '/example-route-prefix', static fn () => 'The response' )->name( 'example-route' ),
		);

		$router->sync_routes_to_url_generator();

		$this->get( '/example-prefix/example-route-prefix' )
			->assertOk()
			->assertContent( 'The response' );

		$this->assertStringEndsWith( '/example-prefix/example-route-prefix', route( 'example-route' ) );
	}

	public function test_route_name_prefix(): void {
		$router = $this->get_router();

		$router->name( 'example-prefix.' )->group(
			static fn () => $router->get( '/example-route-prefix', static fn () => 'The response' )->name( 'example-route' ),
		);

		$router->sync_routes_to_url_generator();

		$this->get( '/example-route-prefix' )
			->assertOk()
			->assertContent( 'The response' );

		$this->assertStringEndsWith( '/example-route-prefix', route( 'example-prefix.example-route' ) );
	}

	public function test_registrar_prefix_applies_without_group(): void {
		$router = $this->get_router();

		$route = $router->prefix( 'direct-prefix' )->get( '/example', static fn () => 'prefixed' );

		$this->assertSame( '/direct-prefix/example', $route->getPath() );
		$this->assertSame( 'prefixed', $router->dispatch( Request::create( 'direct-prefix/example', 'GET' ) )?->getContent() );
	}

	public function test_registrar_where_applies_without_group(): void {
		$router = $this->get_router();

		$router->where( [ 'id' => '\d+' ] )->get( '/where-direct/{id}', static fn ( $id ) => "id-{$id}" );

		$this->assertSame( 'id-123', $router->dispatch( Request::create( 'where-direct/123', 'GET' ) )?->getContent() );

		$this->expectException( ResourceNotFoundException::class );

		$router->dispatch( Request::create( 'where-direct/abc', 'GET' ) );
	}

	public function test_registrar_where_applies_in_group(): void {
		$router = $this->get_router();

		$router->where( [ 'id' => '\d+' ] )->group(
			static fn () => $router->get( '/where-group/{id}', static fn ( $id ) => "id-{$id}" ),
		);

		$this->assertSame( 'id-123', $router->dispatch( Request::create( 'where-group/123', 'GET' ) )?->getContent() );

		$this->expectException( ResourceNotFoundException::class );

		$router->dispatch( Request::create( 'where-group/abc', 'GET' ) );
	}

	public function test_registrar_domain_applies_without_group(): void {
		$router = $this->get_router();

		$router->domain( 'api.example.org' )->get( '/domain-direct', static fn () => 'domain' );

		$this->assertSame( 'domain', $router->dispatch( Request::create( 'http://api.example.org/domain-direct', 'GET' ) )?->getContent() );

		$this->expectException( ResourceNotFoundException::class );

		$router->dispatch( Request::create( 'http://other.example.org/domain-direct', 'GET' ) );
	}

	public function test_registrar_name_applies_without_group(): void {
		$router = $this->get_router();

		$router->name( 'direct-name' )->get( '/direct-named-route', static fn () => 'named' );
		$router->as( 'direct-as' )->get( '/direct-as-route', static fn () => 'as' );

		$router->sync_routes_to_url_generator();

		$this->assertStringEndsWith( '/direct-named-route', route( 'direct-name' ) );
		$this->assertStringEndsWith( '/direct-as-route', route( 'direct-as' ) );
	}

	public function test_registrar_name_is_prefixed_by_group_name(): void {
		$router = $this->get_router();

		$router->name( 'admin.' )->group(
			static fn () => $router->name( 'dashboard' )->get( '/admin-dashboard', static fn () => 'dashboard' ),
		);

		$router->sync_routes_to_url_generator();

		$this->assertStringEndsWith( '/admin-dashboard', route( 'admin.dashboard' ) );
	}

	public function test_registrar_name_prefix_combines_with_route_name(): void {
		$router = $this->get_router();

		$router->name( 'posts.' )->get( '/posts-index', static fn () => 'index' )->name( 'index' );

		$router->sync_routes_to_url_generator();

		$this->assertStringEndsWith( '/posts-index', route( 'posts.index' ) );
	}

	public function test_registrar_name_prefix_allows_multiple_unnamed_routes(): void {
		$router = $this->get_router();

		$router->name( 'posts.' )->get( '/posts-a', static fn () => 'a' );
		$router->name( 'posts.' )->get( '/posts-b', static fn () => 'b' );

		$this->assertSame( 'a', $router->dispatch( Request::create( 'posts-a', 'GET' ) )?->getContent() );
		$this->assertSame( 'b', $router->dispatch( Request::create( 'posts-b', 'GET' ) )?->getContent() );
	}

	public function test_registrar_middleware_applies_once_without_group(): void {
		$router = $this->get_router();

		$route = $router->middleware( Testable_Middleware_Router::class )->get( '/direct-middleware', static fn () => 'middleware' );

		$this->assertSame( [ Testable_Middleware_Router::class ], $route->middleware() );
	}

	public function test_can_middleware_checks_every_ability(): void {
		$this->acting_as( 'author' );

		\Mantle\Facade\Route::get( '/can-multi', static fn () => 'ok' )->middleware( 'can:edit_posts,manage_options' );
		\Mantle\Facade\Route::get( '/can-single', static fn () => 'ok' )->middleware( 'can:edit_posts' );

		$this->get( '/can-multi' )->assertStatus( 403 );
		$this->get( '/can-single' )->assertOk();
	}

	public function test_interface_typed_dependency_is_injected(): void {
		$router = $this->get_router();

		$router->get(
			'iface',
			static fn ( \Mantle\Contracts\Container $container ) => 'ok',
		);

		$this->assertSame( 'ok', $router->dispatch( Request::create( 'iface', 'GET' ) )?->getContent() );
	}

	public function test_nested_route_name_prefix(): void {
		$router = $this->get_router();

		$router->name( 'admin.' )->group(
			static fn () => $router->name( 'users.' )->group(
				static fn () => $router->get( '/nested-named-route', static fn () => 'nested' )->name( 'index' ),
			),
		);

		$router->sync_routes_to_url_generator();

		$this->assertStringEndsWith( '/nested-named-route', route( 'admin.users.index' ) );
	}

	public function test_falsy_route_responses(): void {
		$router = $this->get_router();

		$router->get( 'empty-array', static fn () => [] );
		$router->get( 'zero-string', static fn () => '0' );

		$response = $router->dispatch( Request::create( 'empty-array', 'GET' ) );

		$this->assertNotNull( $response );
		$this->assertSame( '[]', $response->getContent() );
		$this->assertStringContainsString( 'application/json', (string) $response->headers->get( 'content-type' ) );
		$this->assertSame( '0', $router->dispatch( Request::create( 'zero-string', 'GET' ) )?->getContent() );
	}

	public function test_implicit_binding_does_not_resolve_private_post(): void {
		$router = $this->get_router();

		$router->get(
			'bound/{post}',
			[
				'middleware' => Substitute_Bindings::class,
				'callback'   => static fn ( Routing_Test_Post_Model $post ) => $post->name(),
			]
		);

		$post = static::factory()->post->create_and_get( [ 'post_status' => 'private' ] );

		$this->expectException( \Mantle\Database\Model\Model_Not_Found_Exception::class );

		$router->dispatch( Request::create( 'bound/' . $post->post_name, 'GET' ) );
	}

	public function test_implicit_binding_resolves_private_post_for_authorized_user(): void {
		$this->acting_as( 'administrator' );

		$router = $this->get_router();

		$router->get(
			'bound/{post}',
			[
				'middleware' => Substitute_Bindings::class,
				'callback'   => static fn ( Routing_Test_Post_Model $post ) => $post->name(),
			]
		);

		$post = static::factory()->post->create_and_get( [ 'post_status' => 'private' ] );

		$this->assertSame( $post->post_title, $router->dispatch( Request::create( 'bound/' . $post->post_name, 'GET' ) )?->getContent() );
	}

	protected function get_router(): Router {
		$app    = app();
		$router = new Router( $app['events'], $app );

		$app['router'] = $router;

		$app->instance( \Mantle\Contracts\Http\Routing\Router::class, $router );
		$app->instance( 'request', new Request() );

		return $router;
	}
}

class RouteModelBindingStub extends Post {
	public function get_route_key_name(): string {
		return 'route_key';
	}

	public function resolve_route_binding( $value, $field = null ) {
		$this->set_attribute( $field ?? $this->get_route_key_name(), strtoupper( (string) $value ) );
		return $this;
	}
}

class Routing_Test_User_Model extends Post {
	public function get_route_key_name(): string {
		return 'route_key';
	}

	public function where( string $key, mixed $value ): static {
		$this->set( 'value', $value );

		return $this;
	}

	public function resolve_route_binding( $value, $field = null ) {
		$this->set_attribute( $field ?? $this->get_route_key_name(), $value );
		return $this;
	}

	public function first(): static {
		return $this;
	}

	public function firstOrFail(): static {
		return $this;
	}
}

#[Object_Name( 'post' )]
class Routing_Test_Post_Model extends Post {}

class Testable_Middleware_Router {
	public function handle( Request $request, callable $next ): mixed {
		$_SERVER['__middleware'] = $request->getPathInfo();

		return $next( $request );
	}
}
