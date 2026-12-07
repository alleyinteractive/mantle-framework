<?php
/**
 * Middleware class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Http\Attributes;

use Attribute;

/**
 * Apply middleware to every route in a controller, or to one controller method.
 */
#[Attribute( Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE )]
final readonly class Middleware {
	/**
	 * Constructor.
	 *
	 * @param string[]|string $middleware Middleware names, aliases, or groups.
	 */
	public function __construct( public array|string $middleware ) {}
}
