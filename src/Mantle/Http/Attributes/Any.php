<?php
/**
 * Any class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Http\Attributes;

use Attribute;
use Mantle\Http\Routing\Route_Registrar;

/**
 * Register a controller method as a route for every HTTP method.
 */
#[Attribute( Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE )]
final readonly class Any extends Route {
	/**
	 * Constructor.
	 *
	 * @param string                $uri        Route URI, relative to the controller's prefix.
	 * @param string|null           $name       Route name, prefixed by the controller's name prefix.
	 * @param string[]|string       $middleware Middleware for the route.
	 * @param array<string, string> $where      Regular expression constraints for route parameters.
	 */
	public function __construct( string $uri = '/', ?string $name = null, array|string $middleware = [], array $where = [] ) {
		parent::__construct( Route_Registrar::HTTP_METHODS, $uri, $name, $middleware, $where );
	}
}
