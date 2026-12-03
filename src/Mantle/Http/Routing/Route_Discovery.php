<?php
/**
 * Route_Discovery class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Http\Routing;

use LogicException;
use Mantle\Filesystem\Filesystem;
use Mantle\Http\Attributes\Middleware;
use Mantle\Http\Attributes\Name_Prefix;
use Mantle\Http\Attributes\Prefix;
use Mantle\Http\Attributes\Rest_Namespace;
use Mantle\Http\Attributes\Route as Route_Attribute;
use Mantle\Http\Attributes\Without_Middleware;
use Mantle\Support\Arr;
use Mantle\Support\Reflector;
use PhpToken;
use ReflectionClass;
use ReflectionMethod;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Routing\RouteCollection;

/**
 * Discover routes declared with attributes on controllers.
 *
 * Scans directories for controllers, reads their route attributes, and
 * registers the routes with the router. The discovered routes can be cached
 * to a PHP file so the scan doesn't run on every request.
 *
 * @phpstan-type Route_Definition array{
 *   methods: list<string>,
 *   uri: string,
 *   action: array{0: class-string, 1: string},
 *   name: string|null,
 *   middleware: list<string>,
 *   without_middleware: list<string>,
 *   where: array<string, string>,
 *   rest_namespace: string|null,
 * }
 */
class Route_Discovery {
	/**
	 * Discovered routes, loaded once.
	 *
	 * @var list<Route_Definition>|null
	 */
	protected ?array $routes = null;

	/**
	 * Constructor.
	 *
	 * @param string[]    $directories Directories to scan for controllers.
	 * @param string|null $cache_path  Path to the route cache file, if routes can be cached.
	 */
	public function __construct( protected array $directories, protected ?string $cache_path = null ) {}

	/**
	 * Get the discovered routes, from the cache when it exists.
	 *
	 * @return list<Route_Definition>
	 */
	public function routes(): array {
		if ( null !== $this->routes ) {
			return $this->routes;
		}

		if ( $this->is_cached() ) {
			/** @var list<Route_Definition> $routes */
			$routes = require $this->cache_path; // phpcs:ignore WordPressVIPMinimum.Files.IncludingFile.UsingVariable

			return $this->routes = $routes;
		}

		return $this->routes = $this->discover();
	}

	/**
	 * Scan the directories for controllers and read their routes.
	 *
	 * @return list<Route_Definition>
	 */
	public function discover(): array {
		$directories = array_filter( $this->directories, is_dir( ... ) );

		if ( empty( $directories ) ) {
			return [];
		}

		$files  = Finder::create()->files()->name( '*.php' )->in( $directories )->sortByName();
		$routes = [];

		foreach ( $files as $file ) {
			$class = static::class_from_file( $file->getRealPath() );

			if ( $class && class_exists( $class ) ) {
				array_push( $routes, ...static::routes_for( $class ) );
			}
		}

		return $routes;
	}

	/**
	 * Read the routes declared on a controller.
	 *
	 * @param class-string $controller Controller class name.
	 * @return list<Route_Definition>
	 */
	public static function routes_for( string $controller ): array {
		$reflection = new ReflectionClass( $controller );

		if ( ! $reflection->isInstantiable() ) {
			return [];
		}

		$prefix         = Reflector::class_attribute( $controller, Prefix::class )->prefix ?? '';
		$name_prefix    = Reflector::class_attribute( $controller, Name_Prefix::class )->prefix ?? '';
		$rest_namespace = Reflector::class_attribute( $controller, Rest_Namespace::class )?->namespace;

		// Parent class attributes come first so their middleware runs first.
		$class_middleware = static::middleware_from( array_reverse( Reflector::class_attributes( $controller, Middleware::class ) ) );
		$class_without    = static::middleware_from( array_reverse( Reflector::class_attributes( $controller, Without_Middleware::class ) ) );

		$routes = [];

		foreach ( $reflection->getMethods( ReflectionMethod::IS_PUBLIC ) as $method ) {
			$attributes = Reflector::method_attributes( $controller, $method->name, Route_Attribute::class );

			if ( empty( $attributes ) ) {
				continue;
			}

			$method_middleware = static::middleware_from( Reflector::method_attributes( $controller, $method->name, Middleware::class ) );
			$method_without    = static::middleware_from( Reflector::method_attributes( $controller, $method->name, Without_Middleware::class ) );

			foreach ( $attributes as $attribute ) {
				$routes[] = [
					'methods'            => array_values( array_map( strtoupper( ... ), Arr::wrap( $attribute->methods ) ) ),
					'uri'                => '/' . trim( trim( $prefix, '/' ) . '/' . trim( $attribute->uri, '/' ), '/' ),
					'action'             => [ $controller, $method->name ],
					'name'               => null !== $attribute->name ? $name_prefix . $attribute->name : null,
					'middleware'         => [ ...$class_middleware, ...$method_middleware, ...array_values( Arr::wrap( $attribute->middleware ) ) ],
					'without_middleware' => [ ...$class_without, ...$method_without ],
					'where'              => $attribute->where,
					'rest_namespace'     => $rest_namespace,
				];
			}
		}

		return $routes;
	}

	/**
	 * Register the discovered routes with the router.
	 *
	 * Call it inside a route group to apply shared attributes, such as the
	 * "web" middleware group, to the discovered routes.
	 *
	 * @throws LogicException When a route has the same name as one already registered.
	 *
	 * @param Router    $router Router instance.
	 * @param bool|null $rest   Only register REST API routes (true), only web routes (false), or both (null).
	 */
	public function register( Router $router, ?bool $rest = null ): void {
		foreach ( $this->routes() as $route ) {
			$is_rest = null !== $route['rest_namespace'];

			if ( null !== $rest && $rest !== $is_rest ) {
				continue;
			}

			$action = array_filter(
				[
					'callback'            => $route['action'],
					'as'                  => $route['name'],
					'middleware'          => $route['middleware'],
					'excluded_middleware' => $route['without_middleware'],
					'where'               => $route['where'],
				],
			);

			$collection = $is_rest ? $router->get_rest_routes() : $router->get_routes();
			$count      = $collection->count();

			$registered = $is_rest
				? ( new Rest_Route_Registrar( $router, (string) $route['rest_namespace'] ) )->register_route( $route['methods'], $route['uri'], $action )
				: $router->add_route( $route['methods'], $route['uri'], $action );

			// The collection replaces a route that has the same name, so its size doesn't change.
			if ( $collection->count() === $count ) {
				throw new LogicException(
					sprintf(
						'Duplicate route [%s] declared by %s::%s().',
						$registered->get_name(),
						$route['action'][0],
						$route['action'][1],
					),
				);
			}
		}
	}

	/**
	 * Determine if the discovered routes are cached.
	 */
	public function is_cached(): bool {
		return null !== $this->cache_path && is_file( $this->cache_path );
	}

	/**
	 * Scan for routes and write them to the cache file.
	 *
	 * @throws LogicException When no cache path is set or the file cannot be written.
	 */
	public function cache(): void {
		if ( null === $this->cache_path ) {
			throw new LogicException( 'Route discovery has no cache path.' );
		}

		$this->routes = $this->discover();

		$filesystem = new Filesystem();
		$filesystem->ensure_directory_exists( dirname( $this->cache_path ) );

		if ( ! $filesystem->put( $this->cache_path, '<?php return ' . var_export( $this->routes, true ) . ';' . PHP_EOL ) ) { // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
			throw new LogicException( "Unable to write the route cache to [{$this->cache_path}]." );
		}
	}

	/**
	 * Delete the route cache file.
	 */
	public function clear(): void {
		if ( $this->is_cached() ) {
			( new Filesystem() )->delete( (string) $this->cache_path );
		}

		$this->routes = null;
	}

	/**
	 * Get the directories scanned for controllers.
	 *
	 * @return string[]
	 */
	public function directories(): array {
		return $this->directories;
	}

	/**
	 * Flatten middleware attributes into a list of middleware.
	 *
	 * @param array<Middleware|Without_Middleware> $attributes Middleware attributes.
	 * @return list<string>
	 */
	protected static function middleware_from( array $attributes ): array {
		$middleware = [];

		foreach ( $attributes as $attribute ) {
			array_push( $middleware, ...array_values( Arr::wrap( $attribute->middleware ) ) );
		}

		return $middleware;
	}

	/**
	 * Read the name of the first class declared in a PHP file.
	 *
	 * @param string $path File path.
	 */
	protected static function class_from_file( string $path ): ?string {
		$tokens = array_values(
			array_filter(
				PhpToken::tokenize( (string) file_get_contents( $path ) ), // phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown
				static fn ( PhpToken $token ): bool => ! $token->isIgnorable(),
			),
		);

		$namespace = '';

		foreach ( $tokens as $index => $token ) {
			if ( $token->is( T_NAMESPACE ) && isset( $tokens[ $index + 1 ] ) && $tokens[ $index + 1 ]->is( [ T_NAME_QUALIFIED, T_STRING ] ) ) {
				$namespace = $tokens[ $index + 1 ]->text . '\\';
			}

			if ( $token->is( T_CLASS ) && isset( $tokens[ $index + 1 ] ) && $tokens[ $index + 1 ]->is( T_STRING ) && ! ( $tokens[ $index - 1 ] ?? null )?->is( [ T_DOUBLE_COLON, T_NEW ] ) ) {
				return $namespace . $tokens[ $index + 1 ]->text;
			}
		}

		return null;
	}
}
