<?php
/**
 * Casts class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Database\Attributes;

use Attribute;

/**
 * The types a model's attributes are cast to.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Casts {
	/**
	 * Constructor.
	 *
	 * @param array<string, string> $casts Cast types, keyed by attribute name.
	 */
	public function __construct( public array $casts ) {}
}
