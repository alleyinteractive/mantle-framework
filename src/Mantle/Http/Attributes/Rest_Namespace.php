<?php
/**
 * Rest_Namespace class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Http\Attributes;

use Attribute;

/**
 * Register a controller's routes with the WordPress REST API under a namespace.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Rest_Namespace {
	/**
	 * Constructor.
	 *
	 * @param string $namespace REST API namespace, such as "my-plugin/v1".
	 */
	public function __construct( public string $namespace ) {}
}
