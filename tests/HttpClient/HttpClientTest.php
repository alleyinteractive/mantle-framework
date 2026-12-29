<?php
/**
 * HttpClientTest test file.
 *
 * @package Mantle
 */

namespace Mantle\Tests\Http_Client;

use Closure;
use Mantle\Facade\Http;
use Mantle\Http_Client\Factory;
use Mantle\Http_Client\Http_Client_Exception;
use Mantle\Http_Client\Http_Method;
use Mantle\Http_Client\Pending_Request;
use Mantle\Http_Client\Pool;
use Mantle\Http_Client\Request;
use Mantle\Http_Client\Response;
use Mantle\Testing\FrameworkTestCase;
use Mantle\Testing\Mock_Http_Response;

use function Mantle\Http_Client\http_client;
use function Mantle\Support\Helpers\with;

class HttpClientTest extends FrameworkTestCase {
	protected Factory $http_factory;

	protected function setUp(): void {
		parent::setUp();

		$this->http_factory = new Factory();

		$this->prevent_stray_requests();
	}

	public function test_make_post_request(): void {
		$this->fake_request( static fn () => Mock_Http_Response::create()
			->with_status( 200 )
			->with_header( 'Example-Header', 'Example-Value' )
			->with_json( [ 'example' => 'value' ] )
		);

		$response = $this->http_factory->post( 'https://alley.co/', [
			'example' => 'value',
		] );

		$this->assertTrue( $response->ok() );
		$this->assertTrue( $response->is_json() );
		$this->assertFalse( $response->is_xml() );

		$this->assertSame( 'Example-Value', $response->headers()['example-header'] );
		$this->assertSame( 'Example-Value', $response->header('example-header') );
		$this->assertSame( [ 'example' => 'value' ], $response->json() );
		$this->assertSame( 'value', $response->json( 'example' ) );
		$this->assertSame( 'value', $response['example'] );
	}

	public function test_make_get_request(): void {
		$this->fake_request( static fn () => Mock_Http_Response::create()->with_status( 200 ) );

		$response = with( $this->http_factory->get( 'https://example.com/' ) );

		$this->assertTrue( $response->ok() );
	}

	public function test_make_get_request_with_query(): void {
		$this->fake_request();

		$this->http_factory->get( 'https://example.com/', [ 'example' => 'value' ] );

		$this->assertRequestSent( 'https://example.com/?example=value' );
		$this->assertRequestSent(
			static fn ( Request $request ) => 'https://example.com/?example=value' === $request->url()
		);
	}

	public function test_delete_request(): void {
		$this->fake_request();

		$this->http_factory->delete( 'https://example.com/delete/' );

		$this->assertRequestSent( 'https://example.com/delete/' );
		$this->assertRequestSent(
			static fn ( Request $request ) => 'https://example.com/delete/' === $request->url()
				&& 'DELETE' === $request->method()
				&& is_null( $request->body() )
		);
	}

	public function test_make_request_enum(): void {
		$this->fake_request();

		$this->http_factory->method( Http_Method::PUT )->url( 'https://example.com/' )->send();

		$this->assertRequestSent( 'https://example.com/' );
		$this->assertRequestSent(
			static fn ( Request $request ) => 'https://example.com/' === $request->url()
				&& 'PUT' === $request->method()
				&& Http_Method::PUT === $request->enum_method()
		);
	}

	public function test_make_request_with_cookies(): void {
		$cookie = new \WP_Http_Cookie( [
			'name' => 'example',
			'value' => 'value',
		] );

		$this->fake_request( static fn () => Mock_Http_Response::create()
			->with_cookie( $cookie )
			->with_status( 200 )
		);

		$response = with( $this->http_factory->get( 'https://example.com/' ) );

		$this->assertNotEmpty( $response->cookie( 'example' ) );
		$this->assertSame( 'value', $response->cookie( 'example' )->value );
	}

	public function test_make_request_with_json(): void {
		$this->fake_request( static fn () => Mock_Http_Response::create()
			->with_status( 200 )
			->with_json( [ 'example' => 'value' ] )
		);

		$this->http_factory->post( 'https://example.com/', [
			'example' => 'value',
		] );

		$this->assertRequestSent( 'https://example.com/' );
		$this->assertRequestSent(
			static fn ( Request $request ) => 'https://example.com/' === $request->url()
				&& $request->is_json()
				&& $request->json() === [ 'example' => 'value' ]
		);

		// Use the with_json method.
		$this->http_factory->with_json( [ 'example' => 'value-2' ] )
			->post( 'https://example.com/with-json' );

		$this->assertRequestSent(
			static fn ( Request $request ) => 'https://example.com/with-json' === $request->url()
				&& $request->is_json()
				&& $request->json() === [ 'example' => 'value-2' ]
		);
	}

	public function test_make_request_with_mixed_json(): void {
		$this->fake_request( static fn () => Mock_Http_Response::create()
			->with_status( 200 )
			->with_json( [ 'example' => '123' ] )
		);

		$response = $this->http_factory->post( 'https://example.com/', [
			'example' => 'value',
		] );

		$this->assertRequestSent( 'https://example.com/' );

		$this->assertSame( [ 'example' => '123' ], $response->mixed_json()->array() );
		$this->assertSame( '123', $response->mixed_json( 'example' )->string() );
		$this->assertSame( 123, $response->mixed_json( 'example' )->int() );
	}

	public function test_make_request_with_basic_auth(): void {
		$this->fake_request();

		$this->http_factory
			->with_basic_auth( 'user', 'pass' )
			->get( 'https://example.com/basic-auth/' );

		$this->assertRequestSent( static fn ( Request $request ) => $request
			->has_header( 'Authorization', 'Basic dXNlcjpwYXNz' )
			&& 'https://example.com/basic-auth/' === $request->url()
			&& 'GET' === $request->method()
		);
	}

	public function test_make_request_with_token(): void {
		$this->fake_request();

		$this->http_factory
			->with_token( 'token' )
			->get( 'https://example.com/token/' );

		$this->assertRequestSent( static fn ( Request $request ) => $request
			->has_header( 'Authorization', 'Bearer token' )
			&& 'https://example.com/token/' === $request->url()
			&& 'GET' === $request->method()
		);
	}

	public function test_nothing_sent(): void {
		$this->assertNoRequestSent();

		$this->fake_request();

		$this->http_factory->get( 'https://example.com/' );

		$this->assertRequestSent();
	}

	public function test_make_request_with_files(): void {
		$this->markTestSkipped( 'Not implemented yet.' );
	}

	public function test_http_client_with_base_url(): void {
		$this->fake_request();

		$rest_client = Http::base_url( 'https://example.com' );

		$rest_client->get( '/wp-json/wp/v2/posts/' );

		$this->assertRequestSent( 'https://example.com/wp-json/wp/v2/posts/' );
	}

	public function test_http_client_base_url_with_empty_request_path(): void {
		$this->fake_request();

		$rest_client = Http::base_url( 'https://example.com/api' );

		$rest_client->delete();

		$this->assertRequestSent( 'https://example.com/api' );
	}

	public function test_json_scalar_body(): void {
		$this->fake_request( static fn () => Mock_Http_Response::create()->with_body( '123' )->with_header( 'Content-Type', 'application/json' ) );

		$response = Http::get( 'https://example.com/scalar' );

		$this->assertTrue( $response->is_json() );
		$this->assertSame( 123, $response->json() );
	}

	public function test_with_user_agent(): void {
		$this->fake_request();

		Http::with_user_agent( 'MantleBot/1.0' )->get( 'https://example.com/user-agent/' );

		$this->assertRequestSent( static fn ( Request $request ) => 'MantleBot/1.0' === $request->get( 'user-agent' ) );
	}

	public function test_send_keeps_url_set_before_base_url_send(): void {
		$this->fake_request();

		Http::base_url( 'https://example.com' )->url( '/keep-me/' )->send();

		$this->assertRequestSent( 'https://example.com/keep-me/' );
	}

	public function test_repeated_header_replaces_previous_value(): void {
		$this->fake_request();

		Http::with_token( 'first' )->with_token( 'second' )->get( 'https://example.com/token/' );

		$this->assertRequestSent( static fn ( Request $request ) => 'Bearer second' === $request->header( 'Authorization' ) );
	}

	public function test_base_url_slash_normalization(): void {
		$this->fake_request();

		Http::base_url( 'https://example.com/api/' )->get( '/users' );

		$this->assertRequestSent( 'https://example.com/api/users' );
	}

	public function test_query_does_not_persist_between_requests(): void {
		$this->fake_request();

		$client = Http::base_url( 'https://example.com' );

		$client->get( '/a', [ 'x' => 1 ] );
		$client->get( '/b' );

		$this->assertRequestSent( 'https://example.com/a?x=1' );
		$this->assertRequestSent( 'https://example.com/b' );
		$this->assertRequestNotSent( 'https://example.com/b?x=1' );
	}

	public function test_body_does_not_persist_between_requests(): void {
		$this->fake_request();

		$client = Http::base_url( 'https://example.com' );

		$client->post( '/a', [ 'foo' => 'bar' ] );
		$client->get( '/b' );

		$this->assertRequestSent(
			static fn ( Request $request ) => 'https://example.com/a' === $request->url()
				&& 'POST' === $request->method()
				&& [ 'foo' => 'bar' ] === $request->json()
		);
		$this->assertRequestSent(
			static fn ( Request $request ) => 'https://example.com/b' === $request->url()
				&& 'GET' === $request->method()
				&& is_null( $request->body() )
		);
	}

	public function test_url_and_method_do_not_persist_between_requests(): void {
		$this->fake_request();

		$client = Http::base_url( 'https://example.com/api' );

		$client->put( '/a', [ 'foo' => 'bar' ] );
		$client->send();

		$this->assertRequestSent(
			static fn ( Request $request ) => 'https://example.com/api' === $request->url()
				&& 'GET' === $request->method()
				&& is_null( $request->body() )
		);
	}

	public function test_builder_options_persist_between_requests(): void {
		$this->fake_request();

		$client = Http::base_url( 'https://example.com' )
			->with_header( 'X-Foo', 'Bar' )
			->with_json( [ 'shared' => true ] );

		$client->post( '/a' );
		$client->post( '/b' );

		foreach ( [ 'https://example.com/a', 'https://example.com/b' ] as $url ) {
			$this->assertRequestSent(
				static fn ( Request $request ) => $url === $request->url()
					&& 'Bar' === $request->header( 'X-Foo' )
					&& [ 'shared' => true ] === $request->json()
			);
		}
	}

	public function test_retry_resends_per_call_query(): void {
		$this->fake_request( static fn () => Mock_Http_Response::create()->with_status( 500 ) );

		$this->http_factory
			->retry( 3 )
			->get( 'https://example.com/retry/', [ 'x' => 1 ] );

		$this->assertRequestSent( 'https://example.com/retry/?x=1', 3 );
	}

	public function test_pool_does_not_inherit_previous_per_call_state(): void {
		$this->fake_request();

		$client = Http::base_url( 'https://example.com' );

		$client->post( '/a', [ 'foo' => 'bar' ] );
		$client->get( '/b', [ 'x' => 1 ] );

		$client->pool( static fn ( Pool $pool ) => [
			$pool->get( '/c', [ 'y' => 2 ] ),
			$pool->post( '/d', [ 'baz' => 'qux' ] ),
		] );

		$this->assertRequestSent( 'https://example.com/c?y=2' );
		$this->assertRequestSent(
			static fn ( Request $request ) => 'https://example.com/d' === $request->url()
				&& 'POST' === $request->method()
				&& [ 'baz' => 'qux' ] === $request->json()
		);
	}

	public function test_facade_request(): void {
		$this->fake_request();

		Http::get( 'https://example.com/facade/' );

		$this->assertRequestSent( 'https://example.com/facade/' );
	}

	public function test_no_exception_thrown_by_default(): void {
		$this->fake_request( static fn () => Mock_Http_Response::create()->with_status( 500 ) );

		$response = with( $this->http_factory->get( 'https://example.com/' ) );

		$this->assertInstanceOf( Response::class, $response );
		$this->assertSame( 500, $response->status() );
	}

	public function test_no_exception_thrown_if_muted(): void {
		$this->fake_request( static fn () => Mock_Http_Response::create()->with_status( 500 ) );

		$response = with(
			$this->http_factory
				->dont_throw_exception()
				->get( 'https://example.com/' )
		);

		$this->assertInstanceOf( Response::class, $response );
		$this->assertSame( 500, $response->status() );
	}

	public function test_exception_thrown_on_failure(): void {
		$this->fake_request( static fn () => Mock_Http_Response::create()->with_status( 500 ) );

		$this->expectException( Http_Client_Exception::class );

		$this->http_factory
			->throw_exception()
			->get( 'https://example.com/' );
	}

	public function test_retry_exception_on_error(): void {
		$this->fake_request( static fn () => Mock_Http_Response::create()->with_status( 500 ) );

		$this->http_factory
			->retry( 5 )
			->get( 'https://example.com/retry/' );

		$this->assertRequestSent( 'https://example.com/retry/', 5 );
	}

	public function test_retry_exception_on_error_with_exception(): void {
		$this->fake_request( static fn () => Mock_Http_Response::create()->with_status( 500 ) );

		$this->expectException( Http_Client_Exception::class );

		$this->http_factory
			->retry( 5 )
			->throw_exception()
			->get( 'https://example.com/retry/' );

		$this->assertRequestSent( 'https://example.com/retry/', 5 );
	}

	public function test_middleware_request(): void {
		$this->fake_request();

		$this->http_factory
			->middleware( static function ( Pending_Request $request, Closure $next ) {
				$request->url( 'https://example.com/middleware/?modified=true' );

				return $next( $request );
			} )
			->get( 'https://example.com/middleware/' );

		$this->assertRequestSent( 'https://example.com/middleware/?modified=true' );
	}

	public function test_middleware_response(): void {
		$this->fake_request( static fn () => Mock_Http_Response::create()
			->with_header( 'test-header', 'origin-value' )
			->with_body( 'example-body' )
		);

		$response = $this->http_factory
			->middleware( static function ( Pending_Request $request, Closure $next ) {
				$response = $next( $request );

				return new Response( array_merge(
					$response->response(),
					[
						'headers' => [
							'test-header' => 'modified-value',
						],
					],
				) );
			} )
			->get( 'https://example.com/middleware/' );

		$this->assertRequestSent( 'https://example.com/middleware/' );
		$this->assertSame( 'modified-value', $response->header( 'test-header' ) );
		$this->assertSame( 'example-body', $response->body() );
	}

	public function test_wp_error_response(): void {
		$error = new \WP_Error( 'http_request_failed', 'An error occurred.' );

		$this->fake_request( static fn () => $error );

		$response = $this->http_factory->get( 'https://example.com/wp-error/' );

		$this->assertTrue( $response->is_wp_error() );
		$this->assertTrue( $response->failed() );
		$this->assertFalse( $response->successful() );
		$this->assertFalse( $response->ok() );

		$this->assertSame( 'An error occurred.', $response->body() );
	}

	public function test_invalid_json(): void {
		$this->fake_request( static fn () => Mock_Http_Response::create()
			->with_header( 'content-type', 'application/json' )
			->with_body( 'text-body' )
		);

		$response = $this->http_factory->get( 'https://example.com/wp-error/' );

		$this->assertSame( 'text-body', $response->body() );
		$this->assertNull( $response->json() );
	}

	public function test_timeout(): void {
		$this->fake_request();

		$this->http_factory
			->timeout( 9 )
			->get( 'https://example.com/timeout/' );

		$this->assertRequestSent(
			static fn ( Request $request ) => 'https://example.com/timeout/' === $request->url()
				&& 9 === $request->get( 'timeout' )
		);
	}

	public function test_xml_response(): void {
		$this->fake_request( static fn () => Mock_Http_Response::create()
			->with_header( 'content-type', 'application/xml' )
			->with_body(
				<<<EOF
<?xml version="1.0"?>
	<slideshow
		title="Sample Slide Show"
		date="Date of publication"
		author="Yours Truly"
	>
		<slide type="all">
			<title>First Slide Title</title>
			<point>Very interesting!</point>
		</slide>

		<slide type="specific">
			<title>Second Slide Title</title>
			<point>Another point!</point>
		</slide>
</slideshow>
EOF
			)
		);

		$response = $this->http_factory->get( 'https://example.com/xml/' );

		$this->assertTrue( $response->is_xml() );
		$this->assertFalse( $response->is_json() );

		$this->assertSame( 'First Slide Title', (string) $response->xml()->slide[0]->title );
		$this->assertSame( 'First Slide Title', (string) $response['slide']->title );
		$this->assertSame( 'Second Slide Title', (string) $response->xml()->slide[1]->title );

		$this->assertSame( 'Another point!', (string) ( $response->xml( '/slideshow/slide[@type="specific"]/point' )[0] ?? '' ) );
	}

	public function test_reject_unsafe_urls(): void {
		$this->fake_request();

		$rejected = [];

		add_filter(
			'http_request_args',
			static function ( array $args ) use ( &$rejected ): array {
				$rejected[] = $args['reject_unsafe_urls'];

				return $args;
			},
		);

		$this->http_factory->get( 'https://example.com/' );
		$this->http_factory->reject_unsafe_urls()->get( 'https://example.com/' );
		$this->http_factory->reject_unsafe_urls()->reject_unsafe_urls( false )->get( 'https://example.com/' );

		$this->assertSame( [ false, true, false ], $rejected );
	}

	public function test_reject_unsafe_urls_blocks_private_address(): void {
		$this->allow_stray_requests();

		$response = $this->http_factory->reject_unsafe_urls()->get( 'http://10.0.0.1/' );

		$this->assertTrue( $response->is_wp_error() );
		$this->assertSame( 'A valid URL was not provided.', $response->body() );
	}

	public function test_pool_requests(): void {
		$this->fake_request( [
			'https://example.com/async/' => Mock_Http_Response::create()->with_status( 200 ),
			'https://example.com/second-async/' => Mock_Http_Response::create()->with_status( 402 ),
		] );

		$response = $this->http_factory->pool( static fn ( Pool $pool ) => [
			$pool->get( 'https://example.com/async/' ),
			$pool->post( 'https://example.com/second-async/' ),
		] );

		$this->assertSame( 200, $response[0]->status() );
		$this->assertSame( 402, $response[1]->status() );
	}

	public function test_pool_requests_legacy(): void {
		$this->fake_request( [
			'https://example.com/async/' => Mock_Http_Response::create()->with_status( 200 ),
			'https://example.com/second-async/' => Mock_Http_Response::create()->with_status( 402 ),
		] );

		$response = $this->http_factory->pool( static fn ( Pool $pool ) => [
			$pool->method( 'get' )->url( 'https://example.com/async/' ),
			$pool->method( 'get' )->url( 'https://example.com/second-async/' ),
		] );

		$this->assertSame( 200, $response[0]->status() );
		$this->assertSame( 402, $response[1]->status() );
	}

	public function test_pool_requests_name(): void {
		$this->fake_request( [
			'https://example.com/async/' => Mock_Http_Response::create()->with_status( 200 ),
			'https://example.com/second-async/' => Mock_Http_Response::create()->with_status( 402 ),
		] );

		$response = $this->http_factory->pool( static fn ( Pool $pool ) => [
			$pool->as( 'first' )->url( 'https://example.com/async/' ),
			$pool->as( 'second' )->method( 'post' )->url( 'https://example.com/second-async/' ),
		] );

		$this->assertSame( 200, $response['first']->status() );
		$this->assertSame( 402, $response['second']->status() );

		$this->assertRequestSent(
			static fn ( Request $request ) => 'https://example.com/async/' === $request->url()
				&& 'GET' === $request->method()
		);

		$this->assertRequestSent(
			static fn ( Request $request ) => 'https://example.com/second-async/' === $request->url()
				&& 'POST' === $request->method()
		);
	}

	public function test_pool_forward_base_url(): void {
		$this->fake_request( [
			'https://github.com/endpoint-a/' => Mock_Http_Response::create()->with_status( 200 ),
			'https://github.com/endpoint-b/' => Mock_Http_Response::create()->with_status( 404 ),
		] );

		$githubClient = Http::base_url( 'https://github.com' )
			->with_header( 'X-Foo', 'Bar' );

		$response = $githubClient->pool( static fn ( Pool $githubPool ) => [
			$githubPool->url( '/endpoint-a/' ),
			$githubPool->url( '/endpoint-b/' )->method( 'post' ),
		] );

		$this->assertSame( 200, $response[0]->status() );
		$this->assertSame( 404, $response[1]->status() );

		$this->assertRequestSent(
			static fn ( Request $request ) => 'https://github.com/endpoint-a/' === $request->url()
				&& 'GET' === $request->method()
				&& 'Bar' === $request->header( 'X-Foo' )
		);

		$this->assertRequestSent(
			static fn ( Request $request ) => 'https://github.com/endpoint-b/' === $request->url()
				&& 'POST' === $request->method()
		);
	}

	public function test_conditionable_when_request(): void {
		$request = $this->http_factory
			->with_header( 'X-Foo', 'Bar' )
			->when( true, static fn ( Pending_Request $request ) => $request->with_header( 'X-Foo', 'Baz', true ) );

		$this->assertSame( 'Baz', $request->header( 'X-Foo' ) );

		$request = $this->http_factory
			->with_header( 'X-Foo', 'Bar' )
			->when( true )->with_header( 'X-Foo', 'Baz', true );

		$this->assertSame( 'Baz', $request->header( 'X-Foo' ) );

		$request = $this->http_factory
			->with_header( 'X-Foo', 'Bar' )
			->when( false, static fn ( Pending_Request $request ) => $request->with_header( 'X-Foo', 'Baz', true ) );

		$this->assertSame( 'Bar', $request->header( 'X-Foo' ) );
	}

	public function test_conditionable_unless_request(): void {
		$request = $this->http_factory
			->with_header( 'X-Foo', 'Bar' )
			->unless( false, static fn ( Pending_Request $request ) => $request->with_header( 'X-Foo', 'Baz', true ) );

		$this->assertSame( 'Baz', $request->header( 'X-Foo' ) );

		$request = $this->http_factory
			->with_header( 'X-Foo', 'Bar' )
			->unless( false )->with_header( 'X-Foo', 'Baz', true );

		$this->assertSame( 'Baz', $request->header( 'X-Foo' ) );

		$request = $this->http_factory
			->with_header( 'X-Foo', 'Bar' )
			->unless( true, static fn ( Pending_Request $request ) => $request->with_header( 'X-Foo', 'Baz', true ) );

		$this->assertSame( 'Bar', $request->header( 'X-Foo' ) );
	}

	public function test_headers_as_form(): void {
		$request = $this->http_factory
			->as_form();

		$this->assertSame( 'application/x-www-form-urlencoded', $request->header( 'Content-Type' ) );
	}

	public function test_helper_function(): void {
		$this->fake_request();

		http_client()->get( 'https://example.com/' );
		http_client( 'https://example.com/direct' );

		$this->assertRequestSent( 'https://example.com/' );
		$this->assertRequestSent( 'https://example.com/direct' );
	}

	public function test_html_response(): void {
		$this->fake_request( static fn () => Mock_Http_Response::create()
			->with_header( 'content-type', 'text/html' )
			->with_body(
				<<<EOF
<!DOCTYPE html>
<html lang="en">
<head>
		<meta charset="UTF-8">
		<title>Test HTML Response</title>
	</head>
<body>
	<h1>Hello, World!</h1>
</body>
</html>
EOF
			)
		);

		$response = $this->http_factory->get( 'https://example.com/html/' );

		$this->assertTrue( $response->is_html() );
		$this->assertFalse( $response->is_json() );
		$this->assertFalse( $response->is_xml() );

		$response->html()->assertQuerySelectorExists( 'h1' );
	}

	public function test_simple_pie_feed(): void {
		$this->fake_request( 'https://alley.com/feed/' )->with_snapshot();

		$request = $this->http_factory->get( 'https://alley.com/feed/' );

		$this->assertTrue( $request->is_feed() );

		$options_callback = false;

		$feed = $request->feed( function ( \SimplePie $feed ) use ( & $options_callback ) {
			$options_callback = true;

			$this->assertEmpty( $feed->data );
		} );

		$this->assertTrue( $options_callback );
		$this->assertSame( 'Alley', $feed->get_title() );
		$this->assertNotEmpty( $feed->get_items() );
		$this->assertSame( 'https://alley.com/', $feed->get_link() );

		$this->assertCount( 10, $feed->get_items() );

		$item = $feed->get_items()[0];

		// First expected feed item:
		// url: https://alley.com/news/introducing-captain-hook-for-wordpress/
		// title: Introducing Captain Hook for WordPress
		$this->assertSame( 'Introducing Captain Hook for WordPress', $item->get_title() );
		$this->assertSame( 'https://alley.com/news/introducing-captain-hook-for-wordpress/', $item->get_link() );
	}

	public function test_simple_pie_feed_error(): void {
		$this->fake_request( static fn () => Mock_Http_Response::create()
			->with_header( 'content-type', 'text/html' )
			->with_body( '<html><body>Not a feed</body></html>' )
		);

		$request = $this->http_factory->get( 'https://example.com/not-a-feed/' );

		$this->assertFalse( $request->is_feed() );

		$feed = $request->feed();

		$this->assertTrue( $feed->error() !== null );
	}
}
