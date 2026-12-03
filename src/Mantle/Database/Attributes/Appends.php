<?php
/**
 * Appends class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Database\Attributes;

use Attribute;

/**
 * The accessors appended to a model when it is serialized.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Appends {
	/**
	 * Constructor.
	 *
	 * @param string[] $attributes Appended attribute names, each backed by a `get_{attribute}_attribute()` accessor.
	 */
	public function __construct( public array $attributes ) {}
}
