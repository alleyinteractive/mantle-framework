<?php
/**
 * Without_Middleware class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Http\Attributes;

use Attribute;

/**
 * Exclude middleware from every route in a controller, or from one controller method.
 */
#[Attribute( Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE )]
final readonly class Without_Middleware {
	/**
	 * Constructor.
	 *
	 * @param string[]|string $middleware Middleware to exclude, or "*" to exclude all of it.
	 */
	public function __construct( public array|string $middleware = '*' ) {}
}
