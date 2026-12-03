<?php
/**
 * Model_Route class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Database\Attributes;

use Attribute;

/**
 * The route structure for a model's single permalink, such as `/news/{slug}`.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Model_Route {
	/**
	 * Constructor.
	 *
	 * @param string $route Route structure.
	 */
	public function __construct( public string $route ) {}
}
