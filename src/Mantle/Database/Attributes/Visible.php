<?php
/**
 * Visible class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Database\Attributes;

use Attribute;

/**
 * The only attributes of a model included when it is serialized.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Visible {
	/**
	 * Constructor.
	 *
	 * @param string[] $attributes Visible attribute names.
	 */
	public function __construct( public array $attributes ) {}
}
