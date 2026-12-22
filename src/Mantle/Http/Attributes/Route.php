<?php
/**
 * Route class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Http\Attributes;

use Attribute;

/**
 * Register a controller method as a route for the given HTTP methods.
 *
 * Not final: the method-specific attributes such as Get and Post extend it.
 */
#[Attribute( Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE )]
readonly class Route {
	/**
	 * Constructor.
	 *
	 * @param string[]|string       $methods    HTTP methods the route responds to.
	 * @param string                $uri        Route URI, relative to the controller's prefix.
	 * @param string|null           $name       Route name, prefixed by the controller's name prefix.
	 * @param string[]|string       $middleware Middleware for the route.
	 * @param array<string, string> $where      Regular expression constraints for route parameters.
	 */
	public function __construct(
		public array|string $methods,
		public string $uri = '/',
		public ?string $name = null,
		public array|string $middleware = [],
		public array $where = [],
	) {}
}
