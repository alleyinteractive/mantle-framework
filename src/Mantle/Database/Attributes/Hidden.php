<?php
/**
 * Hidden class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Database\Attributes;

use Attribute;

/**
 * The attributes of a model left out when it is serialized.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Hidden {
	/**
	 * Constructor.
	 *
	 * @param string[] $attributes Hidden attribute names.
	 */
	public function __construct( public array $attributes ) {}
}
